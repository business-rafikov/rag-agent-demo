<?php

declare(strict_types=1);

namespace App\Ai;

use App\Enums\AnswerStatus;
use App\Enums\MessageRole;
use App\Enums\QuestionScope;
use App\Enums\StepKind;
use App\Enums\StreamEvent;
use App\Languages\Language;
use App\Models\User;
use App\Search\Filters;
use App\Support\Text;
use Closure;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\UserMessage;
use Laravel\Ai\Responses\Data\FinishReason;
use Throwable;

/** One question from the first check to the stored answer. */
final class AskQuestion
{
    public function __construct(
        private Connector $connector,
        private Budget $budget,
        private RequestLimits $limits,
        private Simulator $simulator,
    ) {}

    /**
     * Checks before anything is stored or paid for. Throws RunStopped if the question is not accepted.
     *
     * @return array{string, ?object} the cleaned question and the conversation
     */
    public function accept(User $user, string $ip, ?int $conversationId, string $question): array
    {
        $question = trim(Text::clean($question));
        if ($question === '') {
            throw new RunStopped(AnswerStatus::Limit, 'Please enter a question.');
        }
        if (mb_strlen($question) > config('limits.question_chars')) {
            throw new RunStopped(
                AnswerStatus::Limit,
                'The question is too long. The limit is ' . config('limits.question_chars') . ' characters.',
            );
        }
        $conversation = $conversationId
            ? DB::table('conversations')->where('id', $conversationId)->where('user_id', $user->id)->first()
            : null;
        if ($conversationId && !$conversation) {
            throw new RunStopped(AnswerStatus::Limit, 'This conversation does not exist.');
        }
        if (
            $conversation
            && DB::table('messages')
                ->where('conversation_id', $conversation->id)
                ->where('role', MessageRole::User)
                ->count() >= config('limits.conversation_questions')
        ) {
            throw new RunStopped(
                AnswerStatus::Limit,
                'This conversation has reached its limit. Please start a new one.',
            );
        }
        $this->limits->count($user->id, $ip);
        if ($problem = $this->connector->findProblem()) {
            throw new RunStopped(AnswerStatus::Off, $problem);
        }
        $this->budget->closeStale();
        if ($this->budget->isUsedUp()) {
            throw new RunStopped(AnswerStatus::Budget, 'The budget for AI answers is used up.');
        }

        return [$question, $conversation];
    }

    /**
     * The fixed question behind the button "Record as finding". It belongs to the last answer of a conversation.
     * The user cannot add words to it, and a question that the user writes never permits the agent to record anything.
     */
    public function getQuestionForRecording(User $user, int $conversationId): string
    {
        $last = DB::table('messages as m')
            ->join('conversations as c', 'c.id', '=', 'm.conversation_id')
            ->where('c.id', $conversationId)
            ->where('c.user_id', $user->id)
            ->orderByDesc('m.id')
            ->first(['m.role', 'm.status', 'm.lang']);
        if (
            $last?->role !== MessageRole::Agent->value
            || !AnswerStatus::tryFrom((string) $last->status)?->canBeRecorded()
        ) {
            throw new RunStopped(AnswerStatus::Limit, 'There is no answer that can be recorded as a finding.');
        }

        return Language::getMessage($last->lang, 'record');
    }

    /**
     * Runs the agent and stores the answer.
     *
     * @param  Closure(StreamEvent, array): void  $emit
     * @param  bool  $mayRecord  the question comes from getQuestionForRecording()
     * @return int number of the answer
     */
    public function answerAndSave(
        User $user,
        ?object $conversation,
        string $question,
        Filters $filters,
        array $filterValues,
        Closure $emit,
        bool $mayRecord = false,
    ): int {
        $start = microtime(true);
        $language = Language::detectOfQuestion($question);
        $conversationId =
            $conversation->id ??
            DB::table('conversations')->insertGetId([
                'user_id' => $user->id,
                'title' => mb_substr($question, 0, config('storage.lengths.conversation_title')),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        $history = $this->getHistory($conversationId);
        DB::table('messages')->insert([
            'conversation_id' => $conversationId,
            'role' => MessageRole::User,
            'content' => $question,
            'lang' => $language,
            'filters' => json_encode($filterValues),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('conversations')
            ->where('id', $conversationId)
            ->update(['updated_at' => now()]);
        $runId = DB::table('agent_runs')->insertGetId([
            'user_id' => $user->id,
            'conversation_id' => $conversationId,
            'question' => $question,
            'provider' => $this->connector->getProvider(),
            'model' => $this->connector->getModel(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $run = new Run($runId, $user->id, $question, $language, $filters, $emit, $mayRecord);
        $emit(StreamEvent::Start, [
            'conversation_id' => $conversationId,
            'lang' => $language,
            'question' => $question,
        ]);

        $error = null;
        $citations = new Citations($run);
        try {
            [$text, $status] = $this->getAnswer($run, $history, $citations);
        } catch (RunStopped $e) {
            [$text, $status, $error] = [$e->getMessage(), $e->status, $e->getMessage()];
        } catch (Throwable $e) {
            // Exceptions from tools can arrive wrapped by the library.
            $stopped = $e->getPrevious() instanceof RunStopped ? $e->getPrevious() : null;
            $stopped || report($e);
            [$text, $status, $error] = [
                $stopped?->getMessage() ?? 'Something went wrong. The answer could not be completed.',
                $stopped->status ?? AnswerStatus::Failed,
                class_basename($e) . ': ' . $e->getMessage(),
            ];
        }

        return $this->saveAnswer($run, $conversationId, $text, $status, $error, $citations, $start);
    }

    /** @return array{string, AnswerStatus} text and status */
    private function getAnswer(Run $run, array $history, Citations $citations): array
    {
        $guard = new StepGuard($run, $this->connector, $this->budget, $this->simulator);
        $isBusinessOnly = config('agent.is_business_only') && config('agent.tools');
        $unrelated = [Language::getMessage($run->language, 'unrelated'), AnswerStatus::Refused];
        if (
            $isBusinessOnly
            && new ScopeCheck($run, $guard, $this->connector)->decide($history) === QuestionScope::Unrelated
        ) {
            return $unrelated;
        }
        $agent = new Auditor($run, $history, $guard, $this->connector);
        $response = $agent->prompt(
            $agent->getQuestion(),
            provider: $this->connector->register(),
            model: $this->connector->getModel(),
        );
        $reason = $response->steps->last()?->finishReason;
        if ($reason === FinishReason::ContentFilter) {
            throw new RunStopped(
                AnswerStatus::Refused,
                'The AI system declined to answer this question. Please word it differently.',
            );
        }
        // Some models write their thoughts into the answer.
        $raw = preg_replace('#<think(?:ing)?>.*?</think(?:ing)?>#su', '', $response->text);
        $isRefused = (bool) preg_match('#<refused\s*/?>#u', $raw);
        $text = AnswerFormat::fix(
            $citations->replaceTags(AnswerCheck::removeTags(preg_replace('#</?refused\s*/?>#u', '', $raw))),
        );
        $isNotFound =
            !$isRefused
            && new AnswerCheck($run, $guard, $this->connector)->isNotFound($raw, $citations->verified !== []);
        if ($isNotFound && !$run->hasSearched && config('agent.tools')) {
            // "Not found" is only true if something was searched. Small models also say it after failed queries.
            throw new RunStopped(
                AnswerStatus::Incomplete,
                'No search succeeded, so it is not known whether the documents contain the answer. Please ask again or word the question differently.',
            );
        }
        if ($isNotFound) {
            return [trim(Language::getMessage($run->language, 'not_found') . "\n\n" . $text), AnswerStatus::NotFound];
        }
        if ($isRefused && $text === '') {
            $text = Language::getMessage($run->language, 'refused');
        }
        if ($isBusinessOnly && !$isRefused && !$run->hasSearched) {
            // Nothing was read from the company's data, so the answer cannot be about it. The model may have been talked into it.
            return $unrelated;
        }
        if ($text === '') {
            throw new RunStopped(AnswerStatus::Failed, 'The AI system gave an empty answer. Please try again.');
        }

        return [
            $text,
            match (true) {
                $isRefused => AnswerStatus::Refused,
                $reason === FinishReason::Length => AnswerStatus::Incomplete,
                !$citations->verified => AnswerStatus::Unverified,
                default => AnswerStatus::Complete,
            },
        ];
    }

    private function saveAnswer(
        Run $run,
        int $conversationId,
        string $text,
        AnswerStatus $status,
        ?string $error,
        Citations $citations,
        float $start,
    ): int {
        return DB::transaction(function () use ($run, $conversationId, $text, $status, $error, $citations, $start) {
            $id = DB::table('messages')->insertGetId([
                'conversation_id' => $conversationId,
                'role' => MessageRole::Agent,
                'content' => $text,
                'lang' => $error ? app()->getLocale() : $run->language,
                'status' => $status,
                'is_simulated' => $this->connector->isSimulated(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach ($citations->verified as $i => $citation) {
                DB::table('citations')->insert(['message_id' => $id, 'number' => $i + 1] + $citation);
            }
            $usage = DB::table('agent_steps')
                ->where('agent_run_id', $run->id)
                ->where('kind', StepKind::Model)
                ->get(['input_tokens', 'output_tokens']);
            DB::table('agent_runs')
                ->where('id', $run->id)
                ->update([
                    'message_id' => $id,
                    'status' => $status,
                    'error' => $error,
                    'cost' => sprintf('%.6F', $run->cost),
                    'input_tokens' => $usage->sum('input_tokens'),
                    'output_tokens' => $usage->sum('output_tokens'),
                    'milliseconds' => (int) ((microtime(true) - $start) * 1000),
                    'citations_rejected' => $citations->rejected,
                    'updated_at' => now(),
                ]);
            DB::table('findings')
                ->whereIn('id', $run->findings)
                ->update(['message_id' => $id]);

            return $id;
        });
    }

    /** Earlier questions and answers. Sources are named, but must be opened again before they can be cited. */
    private function getHistory(int $conversationId): array
    {
        $messages = [];
        foreach (DB::table('messages')->where('conversation_id', $conversationId)->orderBy('id')->get() as $message) {
            if ($message->role === MessageRole::User->value) {
                $messages[] = new UserMessage($message->content);

                continue;
            }
            $files = DB::table('citations as c')
                ->join('docs.documents as d', 'd.id', '=', 'c.document_id')
                ->where('c.message_id', $message->id)
                ->distinct()
                ->get(['d.id', 'd.path']);
            $text = trim(preg_replace('/\s*\[\[\d+]]/', '', $message->content));
            $messages[] = new AssistantMessage(
                ($text ?: '-') .
                    ($files->isEmpty()
                        ? ''
                        : "\n\nSources: " . $files->map(fn($f) => "{$f->path} (document {$f->id})")->implode(', ')),
            );
        }

        return $messages;
    }
}

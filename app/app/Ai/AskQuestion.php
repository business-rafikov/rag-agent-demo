<?php

namespace App\Ai;

use App\Models\User;
use App\Search\Filters;
use App\Support\Language;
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
    public function __construct(private Connector $connector, private Budget $budget, private RequestLimits $limits, private Simulator $simulator) {}

    /**
     * Checks before anything is stored or paid for. Throws RunStopped if the question is not accepted.
     *
     * @return array{string, ?object} the cleaned question and the conversation
     */
    public function accept(User $user, string $ip, ?int $conversationId, string $question): array
    {
        $question = trim(Text::clean($question));
        if ($question === '') {
            throw new RunStopped('limit', 'Please enter a question.');
        }
        if (mb_strlen($question) > config('demo.limits.question_chars')) {
            throw new RunStopped('limit', 'The question is too long. The limit is '.config('demo.limits.question_chars').' characters.');
        }
        $conversation = $conversationId ? DB::table('conversations')->where('id', $conversationId)->where('user_id', $user->id)->first() : null;
        if ($conversationId && ! $conversation) {
            throw new RunStopped('limit', 'This conversation does not exist.');
        }
        if ($conversation && DB::table('messages')->where('conversation_id', $conversation->id)->where('role', 'user')->count() >= config('demo.limits.conversation_questions')) {
            throw new RunStopped('limit', 'This conversation has reached its limit. Please start a new one.');
        }
        $this->limits->count($user->id, $ip);
        if ($problem = $this->connector->problem()) {
            throw new RunStopped('off', $problem);
        }
        $this->budget->closeStale();
        if ($this->budget->isUsedUp()) {
            throw new RunStopped('budget', 'The budget for AI answers is used up.');
        }

        return [$question, $conversation];
    }

    /**
     * Runs the agent and stores the answer.
     *
     * @param  Closure(string, array): void  $emit
     * @return int number of the answer
     */
    public function answer(User $user, ?object $conversation, string $question, Filters $filters, array $filterValues, Closure $emit): int
    {
        $start = microtime(true);
        $language = Language::ofQuestion($question);
        $conversationId = $conversation->id ?? DB::table('conversations')->insertGetId(['user_id' => $user->id, 'title' => mb_substr($question, 0, 120), 'created_at' => now(), 'updated_at' => now()]);
        $history = $this->history($conversationId);
        DB::table('messages')->insert(['conversation_id' => $conversationId, 'role' => 'user', 'content' => $question, 'lang' => $language, 'filters' => json_encode($filterValues), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('conversations')->where('id', $conversationId)->update(['updated_at' => now()]);
        $runId = DB::table('agent_runs')->insertGetId([
            'user_id' => $user->id, 'conversation_id' => $conversationId, 'question' => $question, 'provider' => $this->connector->provider(), 'model' => $this->connector->model(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $run = new Run($runId, $user->id, $question, $language, $filters, $emit);
        $emit('start', ['conversation_id' => $conversationId, 'lang' => $language]);

        $error = null;
        $citations = new Citations($run);
        try {
            [$text, $status] = $this->run($run, $history, $citations);
        } catch (RunStopped $e) {
            [$text, $status, $error] = [$e->getMessage(), $e->status, $e->getMessage()];
        } catch (Throwable $e) {
            // Exceptions from tools can arrive wrapped by the library.
            $stopped = $e->getPrevious() instanceof RunStopped ? $e->getPrevious() : null;
            $stopped || report($e);
            [$text, $status, $error] = [$stopped?->getMessage() ?? 'Something went wrong. The answer could not be completed.', $stopped->status ?? 'failed', class_basename($e).': '.$e->getMessage()];
        }

        return $this->store($run, $conversationId, $text, $status, $error, $citations, $start);
    }

    /** @return array{string, string} text and status */
    private function run(Run $run, array $history, Citations $citations): array
    {
        $agent = new Auditor($run, $history, new StepGuard($run, $this->connector, $this->budget, $this->simulator));
        $response = $agent->prompt($run->question, provider: $this->connector->register(), model: $this->connector->model());
        $reason = $response->steps->last()?->finishReason;
        if ($reason === FinishReason::ContentFilter) {
            throw new RunStopped('refused', 'The AI system declined to answer this question. Please word it differently.');
        }
        // Some models write their thoughts into the answer.
        $raw = preg_replace('#<think(?:ing)?>.*?</think(?:ing)?>#su', '', $response->text);
        $notFound = (bool) preg_match('#<not_found\s*/?>#u', $raw);
        $refused = (bool) preg_match('#<refused\s*/?>#u', $raw);
        $text = $citations->check(preg_replace('#</?(?:not_found|refused)\s*/?>#u', '', $raw));
        if ($notFound && ! $run->searched) {
            // "Not found" is only true if something was searched. Small models also say it after failed queries.
            throw new RunStopped('incomplete', 'No search succeeded, so it is not known whether the documents contain the answer. Please ask again or word the question differently.');
        }
        if ($notFound && ! $citations->verified) {
            return [trim((require resource_path('data/messages.php'))['not_found'][$run->language]."\n\n".$text), 'not_found'];
        }
        if ($refused && $text === '') {
            $text = (require resource_path('data/messages.php'))['refused'][$run->language];
        }
        if ($text === '') {
            throw new RunStopped('failed', 'The AI system gave an empty answer. Please try again.');
        }

        return [$text, match (true) {
            $refused => 'refused',
            $reason === FinishReason::Length => 'incomplete',
            ! $citations->verified => 'unverified',
            default => 'complete',
        }];
    }

    private function store(Run $run, int $conversationId, string $text, string $status, ?string $error, Citations $citations, float $start): int
    {
        return DB::transaction(function () use ($run, $conversationId, $text, $status, $error, $citations, $start) {
            $id = DB::table('messages')->insertGetId(['conversation_id' => $conversationId, 'role' => 'assistant', 'content' => $text, 'lang' => $error ? 'en' : $run->language, 'status' => $status, 'simulated' => $this->connector->provider() === 'simulated', 'created_at' => now(), 'updated_at' => now()]);
            foreach ($citations->verified as $i => $citation) {
                DB::table('citations')->insert(['message_id' => $id, 'number' => $i + 1] + $citation);
            }
            $usage = DB::table('agent_steps')->where('agent_run_id', $run->id)->where('kind', 'model')->selectRaw('COALESCE(SUM(input_tokens), 0) i, COALESCE(SUM(output_tokens), 0) o')->first();
            DB::table('agent_runs')->where('id', $run->id)->update([
                'message_id' => $id, 'status' => $status, 'error' => $error, 'cost' => sprintf('%.6F', $run->cost), 'input_tokens' => $usage->i, 'output_tokens' => $usage->o,
                'milliseconds' => (int) ((microtime(true) - $start) * 1000), 'citations_rejected' => $citations->rejected, 'updated_at' => now(),
            ]);
            DB::table('findings')->whereIn('id', $run->findings)->update(['message_id' => $id]);

            return $id;
        });
    }

    /** Earlier questions and answers. Sources are named, but must be opened again before they can be cited. */
    private function history(int $conversationId): array
    {
        $messages = [];
        foreach (DB::table('messages')->where('conversation_id', $conversationId)->orderBy('id')->get() as $message) {
            if ($message->role === 'user') {
                $messages[] = new UserMessage($message->content);

                continue;
            }
            $files = DB::table('citations as c')->join('docs.documents as d', 'd.id', '=', 'c.document_id')->where('c.message_id', $message->id)->distinct()->get(['d.id', 'd.path']);
            $text = trim(preg_replace('/\s*\[\[\d+]]/', '', $message->content));
            $messages[] = new AssistantMessage(($text ?: '-').($files->isEmpty() ? '' : "\n\nSources: ".$files->map(fn ($f) => "{$f->path} (document {$f->id})")->implode(', ')));
        }

        return $messages;
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Ai\AskQuestion;
use App\Ai\RunStopped;
use App\Ai\SavedAnswers;
use App\Enums\AnswerStatus;
use App\Enums\DocumentType;
use App\Enums\StepKind;
use App\Enums\StepState;
use App\Enums\StreamEvent;
use App\Languages\Language;
use App\Languages\TextForAi;
use App\Search\Filters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatController extends Controller
{
    public function index(Request $request): array
    {
        return DB::table('conversations')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('updated_at')
            ->limit(config('interface.conversations'))
            ->get(['id', 'title', 'updated_at'])
            ->all();
    }

    public function show(Request $request, int $id): array
    {
        $conversation =
            DB::table('conversations')
                ->where('id', $id)
                ->where('user_id', $request->user()->id)
                ->first(['id', 'title']) ?? abort(404);
        $messages = DB::table('messages')->where('conversation_id', $id)->orderBy('id')->pluck('id');

        return [
            'id' => $conversation->id,
            'title' => $conversation->title,
            'messages' => $messages->map(fn($m) => self::getMessage($m))->all(),
        ];
    }

    public function destroy(Request $request, int $id): array
    {
        $isRunning = DB::table('agent_runs')
            ->where('conversation_id', $id)
            ->where('user_id', $request->user()->id)
            ->where('status', AnswerStatus::Running)
            ->exists();
        abort_if($isRunning, 409, 'This conversation is still being answered.');
        // The record of a run belongs to the conversation, but its cost stays counted in the budget.
        DB::table('conversations')->where('id', $id)->where('user_id', $request->user()->id)->delete() ?: abort(404);

        return ['is_done' => true];
    }

    /** Answers with a stream of events: the steps of the agent, then the checked answer. */
    public function ask(Request $request, AskQuestion $ask): StreamedResponse|JsonResponse
    {
        $values = $request->validate([
            'question' => 'required_without:is_recording|missing_with:is_recording|string',
            // Sent by the button "Record as finding" instead of a question
            'is_recording' => 'sometimes|accepted',
            'conversation_id' => 'required_with:is_recording|nullable|integer',
            'filters' => 'array:types,date_from,date_to,language,supplier_id,property_id',
            'filters.types' => 'array',
            'filters.types.*' => Rule::enum(DocumentType::class),
            'filters.date_from' => 'nullable|date_format:Y-m-d',
            'filters.date_to' => 'nullable|date_format:Y-m-d',
            'filters.language' => ['nullable', Rule::in(Language::getCodes())],
            'filters.supplier_id' => 'nullable|integer|min:1',
            'filters.property_id' => 'nullable|integer|min:1',
        ]);
        $filterValues = $values['filters'] ?? [];
        $user = $request->user();
        $mayRecord = isset($values['is_recording']);
        try {
            [$question, $conversation] = $ask->accept(
                $user,
                (string) $request->ip(),
                $values['conversation_id'] ?? null,
                $mayRecord ? $ask->getQuestionForRecording($user, (int) $values['conversation_id']) : $values['question'],
            );
        } catch (RunStopped $e) {
            return response()->json(
                ['status' => $e->status, 'message' => $e->getMessage()],
                $e->status === AnswerStatus::Limit ? 429 : 503,
            );
        }

        return response()->stream(
            function () use ($ask, $user, $conversation, $question, $filterValues, $mayRecord): void {
                // The end of the connection is checked before every AI call, so a cancelled question is stored correctly.
                ignore_user_abort(true);
                set_time_limit(0);
                $id = $ask->answerAndSave(
                    $user,
                    $conversation,
                    $question,
                    Filters::make($filterValues),
                    $filterValues,
                    self::send(...),
                    $mayRecord,
                );
                $message = self::getMessage($id);
                foreach (mb_str_split($message['content'], config('interface.stream_chars')) as $part) {
                    self::send(StreamEvent::Text, ['text' => $part]);
                }
                self::send(StreamEvent::Done, ['message' => $message]);
            },
            200,
            [
                'Content-Type' => 'text/event-stream',
                'Cache-Control' => 'no-cache, no-transform',
                'X-Accel-Buffering' => 'no',
            ],
        );
    }

    public function openSaved(Request $request, SavedAnswers $saved, int $position): array
    {
        return ['conversation_id' => $saved->saveAsConversation($request->user()->id, $position) ?? abort(404)];
    }

    private static function send(StreamEvent $event, array $data): void
    {
        echo "event: {$event->value}\ndata: " .
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) .
            "\n\n";
        if (!app()->runningUnitTests()) {
            ob_get_level() && ob_flush();
            flush();
        }
    }

    public static function getMessage(int $id): array
    {
        $message = DB::table('messages')->where('id', $id)->first();
        $run = DB::table('agent_runs')
            ->where('message_id', $id)
            ->first(['id', 'cost', 'milliseconds', 'citations_rejected']);

        return [
            'id' => $message->id,
            'role' => $message->role,
            'content' => $message->content,
            'lang' => $message->lang,
            'status' => $message->status,
            'is_simulated' => (bool) $message->is_simulated,
            'citations' => DB::table('citations')
                ->where('message_id', $id)
                ->orderBy('number')
                ->get(['id', 'number', 'document_path as path', 'quote', 'translation', 'record_table', 'record_id'])
                ->all(),
            'steps' => $run
                ? DB::table('agent_steps')
                    ->where('agent_run_id', $run->id)
                    ->where('kind', '<>', StepKind::Model)
                    ->orderBy('number')
                    ->get(['kind as tool', 'input', 'summary', 'documents', 'error'])
                    ->map(
                        fn($s) => [
                            'tool' => $s->tool,
                            'state' => $s->error ? StepState::Error : StepState::Done,
                            'input' => json_decode($s->input ?? '[]'),
                            'summary' => $s->summary ?? $s->error,
                            'documents' => DB::table('docs.documents')
                                ->whereIn(
                                    'id',
                                    array_slice(
                                        json_decode($s->documents ?? '[]'),
                                        0,
                                        config('interface.step_documents'),
                                    ),
                                )
                                ->get(['id', 'path'])
                                ->all(),
                        ],
                    )
                    ->all()
                : [],
            'text_for_ai' => $run ? self::findTextForAi($run->id) : [],
            'rejected' => $run->citations_rejected ?? 0,
            'cost' => $run ? (float) $run->cost : null,
            'milliseconds' => $run->milliseconds ?? null,
            'findings' => DB::table('findings')
                ->where('message_id', $id)
                ->get(['id', 'title', 'status'])
                ->all(),
        ];
    }
    /** Documents read for the answer that contain text addressed to an AI system. */
    private static function findTextForAi(int $run): array
    {
        $read = DB::table('agent_steps')
            ->where('agent_run_id', $run)
            ->whereIn('kind', array_filter(StepKind::cases(), fn($kind) => $kind->readsDocuments()))
            ->pluck('documents')
            ->flatMap(fn($documents) => json_decode($documents ?? '[]'))
            ->unique();

        return DB::table('docs.documents as d')
            ->join('docs.pages as p', 'p.document_id', '=', 'd.id')
            ->whereIn('d.id', $read)
            ->orderBy('d.id')
            ->orderBy('p.number')
            ->get(['d.id', 'd.path', 'p.text'])
            ->groupBy('id')
            ->filter(fn($pages) => TextForAi::find($pages->implode('text', "\n")) !== null)
            ->map(fn($pages) => ['id' => $pages[0]->id, 'path' => $pages[0]->path])
            ->values()
            ->all();
    }
}

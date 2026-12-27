<?php

declare(strict_types=1);

namespace App\Ai;

use App\Enums\AnswerStatus;
use App\Enums\MessageRole;
use App\Support\Highlight;
use Illuminate\Support\Facades\DB;

/**
 * Answers to the example questions, prepared during development. They work without any AI call.
 * Their sources are checked in the same way as those of the agent.
 */
final class SavedAnswers
{
    /** @return list<array{position: int, lang: string, question: string}> */
    public function getQuestions(): array
    {
        return array_map(
            fn($i, $e) => ['position' => $i + 1, 'lang' => $e['lang'], 'question' => $e['question']],
            array_keys($this->getAll()),
            $this->getAll(),
        );
    }

    /** Opens the saved answer as a conversation of the user and returns its number. */
    public function saveAsConversation(int $user, int $position): ?int
    {
        $entry = $this->getAll()[$position - 1] ?? null;
        if (!$entry) {
            return null;
        }
        [$text, $citations] = $this->resolve($entry['answer']);

        return DB::transaction(function () use ($user, $entry, $text, $citations) {
            // Opening the same answer again replaces the old copy, if nothing was added to it.
            // Raw SQL: Laravel can count related rows only with models.
            DB::table('conversations as c')
                ->join('messages as m', 'm.conversation_id', '=', 'c.id')
                ->where('c.user_id', $user)
                ->where('c.title', $entry['question'])
                ->where('m.status', AnswerStatus::Saved)
                ->where(DB::table('messages as x')->whereColumn('x.conversation_id', 'c.id')->selectRaw('COUNT(*)'), 2)
                ->pluck('c.id')
                ->each(fn($id) => DB::table('conversations')->where('id', $id)->delete());
            $now = ['created_at' => now(), 'updated_at' => now()];
            $id = DB::table('conversations')->insertGetId(['user_id' => $user, 'title' => $entry['question']] + $now);
            DB::table('messages')->insert(
                [
                    'conversation_id' => $id,
                    'role' => MessageRole::User,
                    'content' => $entry['question'],
                    'lang' => $entry['lang'],
                ] + $now,
            );
            $message = DB::table('messages')->insertGetId(
                [
                    'conversation_id' => $id,
                    'role' => MessageRole::Assistant,
                    'content' => $text,
                    'lang' => $entry['lang'],
                    'status' => AnswerStatus::Saved,
                ] + $now,
            );
            foreach ($citations as $i => $citation) {
                DB::table('citations')->insert(['message_id' => $message, 'number' => $i + 1] + $citation);
            }

            return $id;
        });
    }

    /** @return array{string, list<array>, list<string>} text, verified citations and sources that could not be verified */
    public function resolve(string $answer): array
    {
        $citations = $wrong = [];
        $add = function (?array $citation, string $tag) use (&$citations, &$wrong) {
            if (!$citation) {
                $wrong[] = $tag;

                return '';
            }
            $citations[] = $citation;

            return '[[' . count($citations) . ']]';
        };
        $text = preg_replace_callback(
            '#<cite file="([^"]+)"><q>(.*?)</q>(?:<t>(.*?)</t>)?</cite>|<record table="([a-z_]+)" id="(\d+)"/>#su',
            function ($m) use ($add) {
                if (isset($m[4])) {
                    return $add(
                        DB::connection('agent')->table($m[4])->where('id', $m[5])->exists()
                            ? ['record_table' => $m[4], 'record_id' => (int) $m[5]]
                            : null,
                        $m[0],
                    );
                }
                foreach (
                    DB::table('docs.chunks as c')
                        ->join('docs.documents as d', 'd.id', '=', 'c.document_id')
                        ->where('d.path', $m[1])
                        ->orderBy('c.position')
                        ->get(['c.id', 'c.document_id', 'c.text']) as $chunk
                ) {
                    if (Highlight::find($chunk->text, $m[2])) {
                        return $add(
                            [
                                'chunk_id' => $chunk->id,
                                'document_id' => $chunk->document_id,
                                'document_path' => $m[1],
                                'quote' => $m[2],
                                'translation' => $m[3] ?? null,
                            ],
                            $m[0],
                        );
                    }
                }

                return $add(null, $m[0]);
            },
            $answer,
        );

        return [$text, $citations, $wrong];
    }

    private function getAll(): array
    {
        return require resource_path('data/examples.php');
    }
}

<?php

declare(strict_types=1);

namespace App\Import;

use App\Enums\DocumentType;
use App\Enums\PassageKind;
use App\Languages\Language;

/** Splits a document into passages by structure. Every passage is an exact part of the page text. */
final class Chunker
{
    private int $max;

    private int $min;

    /** Pattern for the beginning of a clause */
    private string $clause;

    public function __construct()
    {
        ['max' => $this->max, 'min' => $this->min] = config('reading.passage');
        $this->clause = str_replace('{digits}', '\d' . implode('', Language::getDigits()), Language::getFormPattern('clause'));
    }

    /** @return list<array{page: int, position: int, kind: PassageKind, text: string, start_char: int}> */
    public function split(Content $content, DocumentType $type): array
    {
        $chunks = [];
        foreach ($content->pages as $n => $page) {
            foreach ($this->splitPage($page['text'], $type) as [$kind, $start, $text]) {
                if (trim($text) === '') {
                    continue;
                }
                $chunks[] = [
                    'page' => $n + 1,
                    'position' => count($chunks) + 1,
                    'kind' => $kind,
                    'text' => $text,
                    'start_char' => $start,
                ];
            }
        }

        return $chunks;
    }

    /** @return list<array{PassageKind, int, string}> */
    private function splitPage(string $text, DocumentType $type): array
    {
        if ($type === DocumentType::Email) {
            return $this->splitLong([[PassageKind::Email, 0, $text]]);
        }
        $blocks = [];
        $position = 0;
        foreach (explode("\n", $text) as $line) {
            $cells = substr_count($line, ' | ') + 1;
            $last = count($blocks) - 1;
            $kind = match (true) {
                $type === DocumentType::PriceList, $cells >= config('reading.passage.table_cells') => PassageKind::Table,
                (bool) preg_match($this->clause, $line) => PassageKind::Clause,
                default => null,
            };
            $length = mb_strlen($line);
            $isShort = $last >= 0 && $blocks[$last][2] < $this->min;
            if ($last < 0) {
                $blocks[] = [$kind ?? PassageKind::Text, $position, $length];
            } elseif ($kind === PassageKind::Clause && !($isShort && $blocks[$last][0] === PassageKind::Clause)) {
                $blocks[] = [PassageKind::Clause, $position, $length];
            } elseif (
                $kind === PassageKind::Table
                && $blocks[$last][0] !== PassageKind::Table
                && !($blocks[$last][0] === PassageKind::Clause)
            ) {
                $blocks[] = [PassageKind::Table, $position, $length];
            } else {
                // Everything else continues the passage before it, for example the totals under a table.
                $blocks[$last][2] = $position + $length - $blocks[$last][1];
            }
            $position += $length + 1;
        }

        return $this->splitLong(array_map(fn($b) => [$b[0], $b[1], mb_substr($text, $b[1], $b[2])], $blocks));
    }

    /** Splits passages that are too long at the end of a line or sentence. */
    private function splitLong(array $blocks): array
    {
        $result = [];
        foreach ($blocks as [$kind, $start, $text]) {
            while (mb_strlen($text) > $this->max) {
                $part = mb_substr($text, 0, $this->max);
                $cut = max((int) mb_strrpos($part, "\n"), 0);
                if ($cut < $this->max * config('reading.passage.cut_from')) {
                    $cut =
                        preg_match('/^.*[' . Language::getSentenceEnds() . ']\s/us', $part, $m)
                        && mb_strlen($m[0]) > $this->max * config('reading.passage.cut_from')
                            ? mb_strlen($m[0])
                            : $this->max;
                }
                $result[] = [$kind, $start, mb_substr($text, 0, $cut)];
                $start += $cut;
                $text = mb_substr($text, $cut);
            }
            $result[] = [$kind, $start, $text];
        }

        return $result;
    }
}

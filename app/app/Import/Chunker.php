<?php

namespace App\Import;

/** Splits a document into passages by structure. Every passage is an exact part of the page text. */
final class Chunker
{
    private const MAX = 1600;

    private const MIN = 60;

    /** The beginning of a clause in any of the languages: "1. ", "Article 2", "第三条", "Статья 4", "المادة ٥" */
    private const CLAUSE = '/^(?:[\d٠-٩០-៩०-९]{1,2}(?:\.\d{1,2})?[.)។]\s|(?:Article|Art\.|Section|Clause|Статья|المادة|अनुच्छेद|មាត្រា|አንቀጽ)\s*[\d٠-٩០-៩०-९]+|第[一二三四五六七八九十百\d]+条)/u';

    /** @return list<array{page: int, position: int, kind: string, text: string, start_char: int}> */
    public function split(Content $content, string $type): array
    {
        $chunks = [];
        foreach ($content->pages as $n => $page) {
            foreach ($this->page($page['text'], $type) as [$kind, $start, $text]) {
                if (trim($text) === '') {
                    continue;
                }
                $chunks[] = ['page' => $n + 1, 'position' => count($chunks) + 1, 'kind' => $kind, 'text' => $text, 'start_char' => $start];
            }
        }

        return $chunks;
    }

    /** @return list<array{string, int, string}> */
    private function page(string $text, string $type): array
    {
        if ($type === 'email') {
            return $this->limit([['email', 0, $text]]);
        }
        $blocks = [];
        $position = 0;
        foreach (explode("\n", $text) as $line) {
            $cells = substr_count($line, ' | ') + 1;
            $last = count($blocks) - 1;
            $kind = match (true) {
                $type === 'price_list', $cells >= 3 => 'table',
                (bool) preg_match(self::CLAUSE, $line) => 'clause',
                default => null,
            };
            $length = mb_strlen($line);
            $short = $last >= 0 && $blocks[$last][2] < self::MIN;
            if ($last < 0) {
                $blocks[] = [$kind ?? 'text', $position, $length];
            } elseif ($kind === 'clause' && ! ($short && $blocks[$last][0] === 'clause')) {
                $blocks[] = ['clause', $position, $length];
            } elseif ($kind === 'table' && $blocks[$last][0] !== 'table' && ! ($blocks[$last][0] === 'clause')) {
                $blocks[] = ['table', $position, $length];
            } else {
                // Everything else continues the passage before it, for example the totals under a table.
                $blocks[$last][2] = $position + $length - $blocks[$last][1];
            }
            $position += $length + 1;
        }

        return $this->limit(array_map(fn ($b) => [$b[0], $b[1], mb_substr($text, $b[1], $b[2])], $blocks));
    }

    /** Splits passages that are too long at the end of a line or sentence. */
    private function limit(array $blocks): array
    {
        $result = [];
        foreach ($blocks as [$kind, $start, $text]) {
            while (mb_strlen($text) > self::MAX) {
                $part = mb_substr($text, 0, self::MAX);
                $cut = max((int) mb_strrpos($part, "\n"), 0);
                if ($cut < self::MAX / 3) {
                    $cut = preg_match('/^.*[.!?。។።؟]\s/us', $part, $m) && mb_strlen($m[0]) > self::MAX / 3 ? mb_strlen($m[0]) : self::MAX;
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

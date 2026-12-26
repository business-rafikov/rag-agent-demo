<?php

declare(strict_types=1);

namespace App\Languages;

use App\Support\Text;

/** The languages of config/languages.php. Recognises them by script, and those in the Latin script by common words. */
final class Language
{
    /** @return array<string, string> code => name */
    public static function names(): array
    {
        return array_column(self::rows(), 'name', 'code');
    }

    /** The names in one line, for the instructions of the AI model */
    public static function list(): string
    {
        return implode(', ', self::names());
    }

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(config('languages'));
    }

    public static function exists(mixed $code): bool
    {
        return is_string($code) && isset(config('languages')[$code]);
    }

    /** Used when a text gives no hint. */
    public static function fallback(): string
    {
        return self::codes()[0];
    }

    /** @return array<string, mixed> one setting of every language that has it: code => value */
    public static function all(string $setting): array
    {
        return array_column(self::rows(), $setting, 'code');
    }

    /** A fixed sentence in this language. */
    public static function message(string $code, string $message): string
    {
        return config('languages')[$code]['messages'][$message];
    }

    /** The same preparation for passages and for search words. */
    public static function normalise(string $text): string
    {
        $text = Text::asciiDigits(Text::clean($text));
        $text = strtr($text, array_merge(...array_values(self::all('same_letters'))));

        return preg_replace(array_values(self::all('ignored_letters')), '', $text);
    }

    /** Pattern for one letter of any of these languages. */
    public static function letterOf(array $languages): string
    {
        // "(?!)" never fits: there is no such language.
        return $languages
            ? '[' . implode('', array_map(fn($script) => "\\p{{$script}}", array_column($languages, 'script'))) . ']'
            : '(?!)';
    }

    /** Pattern for words in the script that several languages share */
    public static function mainScript(): string
    {
        return '/\p{' . config('reading.detection.main_script') . '}+/u';
    }

    /** Pattern for words in all other scripts */
    public static function otherScripts(): string
    {
        return '/(?!\p{' . config('reading.detection.main_script') . '})[\p{L}\p{M}]+/u';
    }

    /** Pattern for letters that can stand far apart inside a word of a PDF file */
    public static function wideLetters(): string
    {
        return '/' . self::letterOf(array_filter(config('languages'), fn($l) => $l['wide_letters'] ?? false)) . '/u';
    }

    /** Characters that end a sentence, for use inside [] of a pattern */
    public static function sentenceEnds(): string
    {
        return '.!?' . implode('', self::all('sentence_end'));
    }

    /** Digits of all scripts, except the Western ones */
    public static function digits(): array
    {
        return array_merge(...array_values(self::all('digits')));
    }

    /** @return list<string> main language first */
    public static function detect(string $text): array
    {
        $scores = [];
        foreach (self::scripts() as $lang => $script) {
            $scores[$lang] = preg_match_all("/\\p{{$script}}/u", $text) * self::weight($lang);
        }
        preg_match_all(self::mainScript(), $text, $m);
        $words = array_map(mb_strtolower(...), $m[0]);
        $hits = [];
        foreach (self::all('words') as $lang => $list) {
            $found = array_intersect($words, explode(' ', $list));
            // One such word can be part of a name or an address.
            $hits[$lang] = count(array_unique($found)) >= config('reading.detection.words') ? count($found) : 0;
        }
        $latin = array_sum(array_map(mb_strlen(...), $words));
        $all = array_sum($hits);
        foreach ($hits as $lang => $n) {
            if ($all > 0 && $n / $all >= config('reading.detection.words_part')) {
                $scores[$lang] = (int) (($latin * $n) / $all);
            }
        }
        $total = array_sum($scores);
        if ($total === 0) {
            return $latin > 0 ? [self::fallback()] : [];
        }
        arsort($scores);

        return array_keys(
            array_filter(
                $scores,
                fn($s) => $s >= config('reading.detection.letters') && $s / $total >= config('reading.detection.part'),
            ),
        ) ?: [array_key_first($scores)];
    }

    /** The language of a question. Names in another script do not count much. */
    public static function ofQuestion(string $text): string
    {
        $latin = preg_match_all('/\p{' . config('reading.detection.main_script') . '}/u', $text);
        foreach (self::scripts() as $lang => $script) {
            $count = preg_match_all("/\\p{{$script}}/u", $text);
            if (
                $count >= config('reading.detection.question_letters')
                && $count * self::weight($lang) >= $latin * config('reading.detection.question_part')
            ) {
                return $lang;
            }
        }
        preg_match_all(self::mainScript(), mb_strtolower($text), $m);
        $letters = self::all('letters');
        $best = [-1, self::fallback()];
        foreach (self::all('words') as $lang => $list) {
            $score = count(array_intersect($m[0], explode(' ', $list)));
            if (
                $score > $best[0]
                || ($score === $best[0] && isset($letters[$lang]) && preg_match("/[{$letters[$lang]}]/u", $text))
            ) {
                $best = [$score, $lang];
            }
        }

        return $best[1];
    }

    /** @return array<string, string> code => script, without the languages in the Latin script */
    public static function scripts(): array
    {
        return array_filter(self::all('script'));
    }

    private static function weight(string $code): int
    {
        return config('languages')[$code]['letter_weight'] ?? 1;
    }

    private static function rows(): array
    {
        return array_map(fn($code, $language) => ['code' => $code] + $language, self::codes(), config('languages'));
    }
}

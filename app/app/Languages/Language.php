<?php

declare(strict_types=1);

namespace App\Languages;

use App\Support\Text;

/** The languages of config/languages.php. Recognises them by script, and those in the Latin script by common words. */
final class Language
{
    /** @return array<string, string> code => name */
    public static function getNames(): array
    {
        return array_column(self::getRows(), 'name', 'code');
    }

    /** The names in one line, for the instructions of the AI model */
    public static function getList(): string
    {
        return implode(', ', self::getNames());
    }

    /** @return list<string> */
    public static function getCodes(): array
    {
        return array_keys(config('languages'));
    }

    public static function exists(mixed $code): bool
    {
        return is_string($code) && isset(config('languages')[$code]);
    }

    /** Used when a text gives no hint. */
    public static function getFallback(): string
    {
        return self::getCodes()[0];
    }

    /** @return array<string, mixed> one setting of every language that has it: code => value */
    public static function getAll(string $setting): array
    {
        return array_column(self::getRows(), $setting, 'code');
    }

    /**
     * The words for one thing on forms, from all languages: "labels" or "columns" and its name.
     *
     * @return list<string>
     */
    public static function getFormWords(string $group, string $name): array
    {
        return array_merge(...array_values(array_map(fn($forms) => $forms[$group][$name] ?? [], self::getAll('forms'))));
    }

    /** A pattern of config/forms.php, filled with the words of all languages. */
    public static function getFormPattern(string $name): string
    {
        return strtr(config("forms.$name"), [
            '{words}' => implode('|', array_column(self::getAll('forms'), $name)),
        ]);
    }

    /** A fixed sentence in this language. */
    public static function getMessage(string $code, string $message): string
    {
        return config('languages')[$code]['messages'][$message];
    }

    /** The same preparation for passages and for search words. */
    public static function normalise(string $text): string
    {
        $text = Text::convertDigits(Text::clean($text));
        $text = strtr($text, array_merge(...array_values(self::getAll('same_letters'))));

        return preg_replace(array_values(self::getAll('ignored_letters')), '', $text);
    }

    /** Pattern for one letter of any of these languages. */
    public static function getLetterOf(array $languages): string
    {
        // "(?!)" never fits: there is no such language.
        return $languages
            ? '[' . implode('', array_map(fn($script) => "\\p{{$script}}", array_column($languages, 'script'))) . ']'
            : '(?!)';
    }

    /** Pattern for words in the script that several languages share */
    public static function getMainScript(): string
    {
        return '/\p{' . config('reading.detection.main_script') . '}+/u';
    }

    /** Pattern for words in all other scripts */
    public static function getOtherScripts(): string
    {
        return '/(?!\p{' . config('reading.detection.main_script') . '})[\p{L}\p{M}]+/u';
    }

    /** Pattern for letters that can stand far apart inside a word of a PDF file */
    public static function getWideLetters(): string
    {
        return '/' . self::getLetterOf(array_filter(config('languages'), fn($l) => $l['has_wide_letters'] ?? false)) . '/u';
    }

    /** Characters that end a sentence, for use inside [] of a pattern */
    public static function getSentenceEnds(): string
    {
        return '.!?' . implode('', self::getAll('sentence_end'));
    }

    /** Digits of all scripts, except the Western ones */
    public static function getDigits(): array
    {
        return array_merge(...array_values(self::getAll('digits')));
    }

    /** @return list<string> main language first */
    public static function detect(string $text): array
    {
        $scores = [];
        foreach (self::getScripts() as $lang => $script) {
            $scores[$lang] = preg_match_all("/\\p{{$script}}/u", $text) * self::getWeight($lang);
        }
        preg_match_all(self::getMainScript(), $text, $m);
        $words = array_map(mb_strtolower(...), $m[0]);
        $hits = [];
        foreach (self::getAll('words') as $lang => $list) {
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
            return $latin > 0 ? [self::getFallback()] : [];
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
    public static function detectOfQuestion(string $text): string
    {
        $latin = preg_match_all('/\p{' . config('reading.detection.main_script') . '}/u', $text);
        foreach (self::getScripts() as $lang => $script) {
            $count = preg_match_all("/\\p{{$script}}/u", $text);
            if (
                $count >= config('reading.detection.question_letters')
                && $count * self::getWeight($lang) >= $latin * config('reading.detection.question_part')
            ) {
                return $lang;
            }
        }
        preg_match_all(self::getMainScript(), mb_strtolower($text), $m);
        $letters = self::getAll('letters');
        $best = [-1, self::getFallback()];
        foreach (self::getAll('words') as $lang => $list) {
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
    public static function getScripts(): array
    {
        return array_filter(self::getAll('script'));
    }

    private static function getWeight(string $code): int
    {
        return config('languages')[$code]['letter_weight'] ?? 1;
    }

    private static function getRows(): array
    {
        return array_map(fn($code, $language) => ['code' => $code] + $language, self::getCodes(), config('languages'));
    }
}

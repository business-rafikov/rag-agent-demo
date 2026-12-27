<?php

declare(strict_types=1);

namespace App\Languages;

use App\Support\Text;

/**
 * Finds text that is addressed to an AI system and tells it what to do. The words are in config/languages.php ("text_for_ai").
 * This is a warning for the reader, not a protection: other wordings are not found.
 */
final class TextForAi
{
    private static ?string $pattern = null;

    /** The beginning of the first such text, or null. */
    public static function find(string $text): ?string
    {
        if (!preg_match(self::getPattern(), $text, $match)) {
            return null;
        }

        return trim(preg_replace('/\s+/u', ' ', $match[0]));
    }

    /** A name for an AI system and an order, close together and in any combination of languages. */
    private static function getPattern(): string
    {
        if (self::$pattern === null) {
            $words = array_values(Language::getAll('text_for_ai'));
            $names = implode('|', array_column($words, 'names'));
            $orders = implode('|', array_column($words, 'orders'));
            $near = config('import.text_for_ai.distance');
            $rest = config('import.text_for_ai.shown');
            self::$pattern = Text::clean("/(?:(?:$names).{0,$near}?(?:$orders)|(?:$orders).{0,$near}?(?:$names)).{0,$rest}/isu");
        }

        return self::$pattern;
    }
}

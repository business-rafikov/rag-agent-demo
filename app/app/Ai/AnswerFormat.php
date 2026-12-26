<?php

declare(strict_types=1);

namespace App\Ai;

/** Keeps every answer in the one permitted format: paragraphs, lists, bold text and tables. */
final class AnswerFormat
{
    /** Pattern => replacement, for Markdown that is not permitted. The text itself stays. */
    private const array REPLACEMENTS = [
        // Fences of code blocks
        '/^\h*(?:`{3,}|~{3,}).*$/mu' => '',
        '/`/u' => '',
        // Quoted blocks
        '/^\h*(?:>\h?)+/mu' => '',
        // Horizontal lines, also those that make a heading of the line above
        '/^\h*([-*_=])(?:\h*\1){2,}\h*$/mu' => '',
        // Headings become bold text.
        '/^\h*#{1,6}\h+\**(.+?)\**\h*#*\h*$/mu' => '**$1**',
        '/\n{3,}/u' => "\n\n",
    ];

    public static function fix(string $answer): string
    {
        return trim(preg_replace(array_keys(self::REPLACEMENTS), self::REPLACEMENTS, $answer));
    }
}

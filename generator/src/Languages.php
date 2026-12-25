<?php

declare(strict_types=1);

namespace Generator;

/** Reads data/languages.php. */
final class Languages
{
    public static function font(string $lang): string
    {
        return self::all()[$lang]['font'];
    }

    public static function direction(string $lang): string
    {
        return self::all()[$lang]['direction'];
    }

    public static function isRtl(string $lang): bool
    {
        return self::direction($lang) === 'rtl';
    }

    /** All fonts for a style sheet, the one of this language first. */
    public static function fonts(string $lang): string
    {
        $fonts = array_column(self::all(), 'font');

        return implode(
            ',',
            array_map(fn($font) => "\"$font\"", array_unique(['Noto Sans', self::font($lang), ...$fonts])),
        );
    }

    private static function all(): array
    {
        static $all = null;

        return $all ??= require __DIR__ . '/../data/languages.php';
    }
}

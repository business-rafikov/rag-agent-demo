<?php

declare(strict_types=1);

namespace Generator;

/** Reads data/languages.php. */
final class Languages
{
    public static function getFont(string $lang): string
    {
        return self::getAll()[$lang]['font'];
    }

    public static function getDirection(string $lang): string
    {
        return self::getAll()[$lang]['direction'];
    }

    public static function isRtl(string $lang): bool
    {
        return self::getDirection($lang) === 'rtl';
    }

    /** All fonts for a style sheet, the one of this language first. */
    public static function getFonts(string $lang): string
    {
        $fonts = array_column(self::getAll(), 'font');

        return implode(
            ',',
            array_map(fn($font) => "\"$font\"", array_unique(['Noto Sans', self::getFont($lang), ...$fonts])),
        );
    }

    private static function getAll(): array
    {
        static $all = null;

        return $all ??= require __DIR__ . '/../data/languages.php';
    }
}

<?php

declare(strict_types=1);

namespace Generator;

use DateTimeImmutable;

/** Numbers and dates the way each language writes them. */
final class Format
{
    private const DIGITS = [
        'arab' => ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
        'khmr' => ['០', '១', '២', '៣', '៤', '៥', '៦', '៧', '៨', '៩'],
    ];

    public static function convertDigits(string $text, ?string $system): string
    {
        return $system === null ? $text : strtr($text, array_map(strval(...), self::DIGITS[$system]));
    }

    public static function formatNumber(float $value, string $lang, int $decimals = 2, ?string $system = null): string
    {
        $text = match ($lang) {
            'fr', 'ru' => number_format($value, $decimals, ',', "\u{00A0}"),
            'hi' => self::formatIndian($value, $decimals),
            default => number_format($value, $decimals, '.', ','),
        };

        return self::convertDigits($text, $system);
    }

    /** Quantities without unnecessary decimals. */
    public static function formatQuantity(float $value, string $lang, ?string $system = null): string
    {
        return self::formatNumber($value, $lang, floor($value) === $value ? 0 : 1, $system);
    }

    public static function formatDate(string $date, string $lang, ?string $system = null): string
    {
        $d = new DateTimeImmutable($date);
        $text = match ($lang) {
            'en' => $d->format('j F Y'),
            'ru' => $d->format('d.m.Y'),
            'hi' => $d->format('d-m-Y'),
            'zh' => $d->format('Y年n月j日'),
            'am' => self::formatEthiopian($date) . ' ዓ.ም. (' . $d->format('d/m/Y') . ')',
            default => $d->format('d/m/Y'),
        };

        return self::convertDigits($text, $system);
    }

    public static function formatMonth(string $period, string $lang): string
    {
        [$year, $month] = array_map(intval(...), explode('-', $period));
        $names = [
            'fr' => [
                'janvier',
                'février',
                'mars',
                'avril',
                'mai',
                'juin',
                'juillet',
                'août',
                'septembre',
                'octobre',
                'novembre',
                'décembre',
            ],
            'km' => ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ'],
            'ru' => [
                'январь',
                'февраль',
                'март',
                'апрель',
                'май',
                'июнь',
                'июль',
                'август',
                'сентябрь',
                'октябрь',
                'ноябрь',
                'декабрь',
            ],
            'ar' => [
                'يناير',
                'فبراير',
                'مارس',
                'أبريل',
                'مايو',
                'يونيو',
                'يوليو',
                'أغسطس',
                'سبتمبر',
                'أكتوبر',
                'نوفمبر',
                'ديسمبر',
            ],
            'hi' => [
                'जनवरी',
                'फ़रवरी',
                'मार्च',
                'अप्रैल',
                'मई',
                'जून',
                'जुलाई',
                'अगस्त',
                'सितंबर',
                'अक्टूबर',
                'नवंबर',
                'दिसंबर',
            ],
        ];

        return match ($lang) {
            'zh' => "{$year}年{$month}月",
            'km', 'fr', 'ru', 'ar', 'hi' => $names[$lang][$month - 1] . ' ' . $year,
            'am' => sprintf('%02d/%d', $month, $year),
            default => new DateTimeImmutable("$period-01")->format('F Y'),
        };
    }

    /** Ethiopian calendar: 13 months, 7-8 years behind. */
    public static function formatEthiopian(string $date): string
    {
        [$y, $m, $d] = array_map(intval(...), explode('-', $date));
        $a = intdiv(14 - $m, 12);
        $yy = $y + 4800 - $a;
        $jdn =
            $d +
            intdiv(153 * ($m + 12 * $a - 3) + 2, 5) +
            365 * $yy +
            intdiv($yy, 4) -
            intdiv($yy, 100) +
            intdiv($yy, 400) -
            32045;
        $r = ($jdn - 1723856) % 1461;
        $n = ($r % 365) + 365 * intdiv($r, 1460);
        $year = 4 * intdiv($jdn - 1723856, 1461) + intdiv($r, 365) - intdiv($r, 1460);

        return sprintf('%02d/%02d/%d', ($n % 30) + 1, intdiv($n, 30) + 1, $year);
    }

    private static function formatIndian(float $value, int $decimals): string
    {
        [$whole, $fraction] = array_pad(explode('.', number_format($value, $decimals, '.', '')), 2, null);
        $tail = substr($whole, -3);
        $head = substr($whole, 0, -3);
        $head = $head === '' ? '' : preg_replace('/\B(?=(\d{2})+$)/', ',', $head) . ',';

        return $head . $tail . ($fraction === null ? '' : ".$fraction");
    }
}

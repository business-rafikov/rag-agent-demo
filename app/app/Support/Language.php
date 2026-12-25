<?php

namespace App\Support;

/** Recognises the eight languages by script, and English and French by common words. */
final class Language
{
    public const NAMES = ['en' => 'English', 'fr' => 'French', 'ar' => 'Arabic', 'hi' => 'Hindi', 'ru' => 'Russian', 'zh' => 'Chinese', 'km' => 'Khmer', 'am' => 'Amharic'];

    private const SCRIPTS = ['ar' => 'Arabic', 'hi' => 'Devanagari', 'ru' => 'Cyrillic', 'zh' => 'Han', 'km' => 'Khmer', 'am' => 'Ethiopic'];

    private const WORDS = [
        'en' => 'the and of to is are was were for with by not this that which what who from all any been has have paid invoice customer supplier quantity unit price amount number item valid please how many did does',
        'fr' => 'le la les des du de et est sont pour avec sur par pas ce cette qui que quel quelle quels quelles une un aux au dans facture prix montant quantité client fournisseur vous nous votre été combien',
    ];

    /** @return list<string> main language first */
    public static function detect(string $text): array
    {
        $scores = [];
        foreach (self::SCRIPTS as $lang => $script) {
            $count = preg_match_all("/\\p{{$script}}/u", $text);
            // One Chinese character carries about as much as three letters.
            $scores[$lang] = $lang === 'zh' ? $count * 3 : $count;
        }
        $latin = 0;
        preg_match_all('/\p{Latin}+/u', $text, $m);
        $words = array_map(mb_strtolower(...), $m[0]);
        $hits = [];
        foreach (self::WORDS as $lang => $list) {
            $found = array_intersect($words, explode(' ', $list));
            // One such word can be part of a name or an address.
            $hits[$lang] = count(array_unique($found)) >= 2 ? count($found) : 0;
        }
        $latin = array_sum(array_map(mb_strlen(...), $words));
        $all = array_sum($hits);
        foreach ($hits as $lang => $n) {
            if ($all > 0 && $n / $all >= 0.25) {
                $scores[$lang] = (int) ($latin * $n / $all);
            }
        }
        $total = array_sum($scores);
        if ($total === 0) {
            return $latin > 0 ? ['en'] : [];
        }
        arsort($scores);

        return array_keys(array_filter($scores, fn ($s) => $s >= 12 && $s / $total >= 0.035)) ?: [array_key_first($scores)];
    }

    /** The language of a question. Names in another script do not count much. */
    public static function ofQuestion(string $text): string
    {
        foreach (self::SCRIPTS as $lang => $script) {
            $count = preg_match_all("/\\p{{$script}}/u", $text);
            $latin = preg_match_all('/\p{Latin}/u', $text);
            if ($count >= 3 && $count * ($lang === 'zh' ? 3 : 1) >= $latin * 0.5) {
                return $lang;
            }
        }
        preg_match_all('/\p{Latin}+/u', mb_strtolower($text), $m);
        $score = fn (string $lang) => count(array_intersect($m[0], explode(' ', self::WORDS[$lang])));

        return $score('fr') > $score('en') || ($score('fr') === $score('en') && preg_match('/[éèêàçùôî]/u', $text)) ? 'fr' : 'en';
    }
}

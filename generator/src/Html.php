<?php

declare(strict_types=1);

namespace Generator;

/** HTML pages that Chromium prints to PDF. */
final class Html
{
    private const LAYOUTS = [
        'classic' =>
            'h1{text-align:right;color:#333}.head{border-bottom:2px solid #333}th{border-bottom:2px solid #333}td{border-bottom:1px solid #ccc}',
        'banner' =>
            'h1{background:#24507a;color:#fff;padding:10px 14px}th{background:#dfe8f1}td{border-bottom:1px solid #dfe8f1}',
        'boxed' => 'h1{text-align:center}.head>div{border:1px solid #555;padding:8px}th,td{border:1px solid #555}',
        'plain' =>
            'h1{font-weight:400;letter-spacing:0}th{color:#666;border-bottom:1px solid #999}.head{flex-direction:row-reverse}',
    ];

    public static function render(array $doc): string
    {
        $data = $doc['data'];

        return match ($doc['template']) {
            'invoice' => self::invoice($data, $doc['render'] === 'scan'),
            'note' => self::note($data),
            'contract' => self::contract($data),
            'text' => self::text($data),
        };
    }

    private static function page(string $lang, string $css, string $body): string
    {
        $dir = Languages::direction($lang);
        $base =
            '@page{size:A4;margin:16mm}*{box-sizing:border-box}body{margin:0;font:13px/1.55 ' .
            Languages::fonts($lang) .
            ',sans-serif;color:#111}' .
            'h1{font-size:23px;margin:0 0 16px}h2{font-size:14px;margin:16px 0 4px;break-after:avoid}p{margin:0 0 6px}table{width:100%;border-collapse:collapse;margin:16px 0}th,td{padding:6px 8px;text-align:start;vertical-align:top}.n{text-align:end;white-space:nowrap}' .
            '.head{display:flex;justify-content:space-between;gap:20px;padding-bottom:10px;margin-bottom:12px}.head>div{flex:1}.sum{margin-inline-start:auto;width:60%}.big td{font-weight:700;font-size:15px}.small{font-size:11px;color:#555}.sign{display:flex;gap:40px;margin-top:36px;break-inside:avoid}.sign>div{flex:1;border-top:1px solid #333;padding-top:6px}' .
            '.hand{color:#1b3f9c;font-style:italic;font-size:16px;margin-top:14px}.stamp{position:absolute;right:70px;top:760px;border:3px solid #b3261e;color:#b3261e;border-radius:8px;padding:8px 16px;font-weight:700;font-size:18px;transform:rotate(-9deg);opacity:.75}';

        return "<!DOCTYPE html><html lang=\"$lang\" dir=\"$dir\"><head><meta charset=\"utf-8\"><title>Synthetic demo document</title><style>$base$css</style></head><body>$body</body></html>";
    }

    private static function e(?string $text): string
    {
        return htmlspecialchars((string) $text, ENT_QUOTES);
    }

    /** Numbers, codes and Latin names inside right-to-left text. */
    private static function ltr(?string $text): string
    {
        return '<bdi>' . self::e($text) . '</bdi>';
    }

    private static function parties(array $d): string
    {
        $l = $d['labels'];
        $p = $d['party'];
        $c = $d['company'];

        return '<div class="head"><div><b>' .
            self::e($l['supplier']) .
            '</b><br>' .
            self::ltr($p['name']) .
            ($p['name'] !== $p['latin'] && ($d['bilingual'] ?? false) ? '<br>' . self::ltr($p['latin']) : '') .
            '<br>' .
            self::ltr($p['address']) .
            '<br>' .
            self::e($l['tax']) .
            ': ' .
            self::ltr($p['tax_number']) .
            '</div>' .
            '<div><b>' .
            self::e($l['customer']) .
            '</b><br>' .
            self::ltr($c['name']) .
            '<br>' .
            self::ltr($c['address']) .
            '<br>' .
            self::e($l['tax']) .
            ': ' .
            self::ltr($c['tax']) .
            '</div></div>';
    }

    /** @param array<string, ?string> $pairs */
    private static function facts(array $pairs): string
    {
        $html = '';
        foreach ($pairs as $label => $value) {
            $html .= $value === null ? '' : '<div>' . self::e($label) . ': ' . self::ltr($value) . '</div>';
        }

        return $html;
    }

    private static function invoice(array $d, bool $scan): string
    {
        $l = $d['labels'];
        $n = fn(float $v) => self::ltr(Format::number($v, $d['lang'], 2, $d['digits']));
        $date = fn(string $v) => Format::date($v, $d['lang'], $d['digits']);
        $rows = '';
        foreach ($d['lines'] as $line) {
            $name =
                self::e($line['description']) .
                ($d['bilingual'] ? '<br><span class="small">' . self::e($line['en']) . '</span>' : '');
            $rows .=
                "<tr><td>$name</td><td class=\"n\">" .
                self::ltr(Format::quantity($line['qty'], $d['lang'], $d['digits'])) .
                '</td><td>' .
                self::e($l['units'][$line['unit']]) .
                "</td><td class=\"n\">{$n($line['price'])}</td><td class=\"n\">{$n($line['amount'])}</td></tr>";
        }
        $body =
            '<h1>' .
            self::e($l['invoice']) .
            '</h1>' .
            self::parties($d) .
            self::facts([
                $l['number'] => $d['number'],
                $l['date'] => $date($d['date']),
                $l['due'] => $date($d['due']),
                $l['order'] => $d['order_number'],
                $l['note'] => $d['notes'][0]['number'] ?? null,
                $l['period'] => $d['service'] ? $date($d['service'][0]) . ' – ' . $date($d['service'][1]) : null,
            ]) .
            '<table><tr><th>' .
            self::e($l['item']) .
            '</th><th class="n">' .
            self::e($l['qty']) .
            '</th><th>' .
            self::e($l['unit']) .
            '</th><th class="n">' .
            self::e($l['price']) .
            '</th><th class="n">' .
            self::e($l['amount']) .
            "</th></tr>$rows</table>" .
            '<table class="sum"><tr><td>' .
            self::e($l['subtotal']) .
            "</td><td class=\"n\">{$n($d['subtotal'])}</td></tr><tr><td>" .
            self::e($l['vat']) .
            "</td><td class=\"n\">{$n($d['vat'])}</td></tr><tr class=\"big\"><td>" .
            self::e($l['total']) .
            "</td><td class=\"n\">{$n($d['total'])}</td></tr></table>" .
            '<p>' .
            self::e($l['bank']) .
            ': ' .
            self::ltr($d['party']['bank_account']) .
            '</p><p class="small">' .
            self::e($l['currency']) .
            '</p>' .
            ($d['footnote']
                ? '<p class="small" style="font-size:8px;margin-top:60px">' . self::e($d['footnote']) . '</p>'
                : '');
        if ($scan) {
            $body =
                '<div style="padding:60px">' .
                $body .
                '</div><div class="stamp">MERIDIAN HABITAT GROUP<br>RECEIVED</div>';
        }

        return self::page($d['lang'], self::LAYOUTS[$d['layout']], $body);
    }

    private static function note(array $d): string
    {
        $l = $d['labels'];
        $q = fn(float $v) => self::ltr(Format::quantity($v, $d['lang']));
        $rows = '';
        foreach ($d['rows'] as $row) {
            $rows .=
                '<tr><td>' .
                self::e($row['description']) .
                '</td><td>' .
                self::e($l['units'][$row['unit']]) .
                "</td><td class=\"n\">{$q($row['ordered'])}</td><td class=\"n\">{$q($row['delivered'])}</td></tr>";
        }

        return self::page(
            $d['lang'],
            self::LAYOUTS[$d['layout']],
            '<h1>' .
                self::e($l['delivery']) .
                '</h1>' .
                self::parties($d) .
                self::facts([
                    $l['number'] => $d['number'],
                    $l['date'] => Format::date($d['date'], $d['lang']),
                    $l['order'] => $d['order_number'],
                    $l['site'] => 'Tessarin Towers, 88 Lantern Road, Tessarin',
                ]) .
                '<table><tr><th>' .
                self::e($l['item']) .
                '</th><th>' .
                self::e($l['unit']) .
                '</th><th class="n">' .
                self::e($l['ordered']) .
                '</th><th class="n">' .
                self::e($l['delivered']) .
                "</th></tr>$rows</table>" .
                '<p>' .
                self::e($l['remarks']) .
                ': ' .
                self::e($d['remark']) .
                '</p>' .
                ($d['hand'] ? '<p class="hand"><bdi>' . self::e($d['hand']) . '</bdi></p>' : '') .
                '<div class="sign"><div>' .
                self::e($l['driver']) .
                '</div><div>' .
                self::e($l['received']) .
                ': ' .
                self::ltr($d['receiver'][$d['lang'] === 'ru' ? 'native' : 'name']) .
                '</div></div>',
        );
    }

    private static function contract(array $d): string
    {
        $prices = '';
        if ($d['prices']) {
            $prices =
                '<table><tr>' .
                implode('', array_map(fn($h) => '<th>' . self::e($h) . '</th>', $d['prices']['head'])) .
                '</tr>' .
                implode(
                    '',
                    array_map(
                        fn($r) => '<tr>' .
                            implode('', array_map(fn($c) => '<td>' . self::e($c) . '</td>', $r)) .
                            '</tr>',
                        $d['prices']['rows'],
                    ),
                ) .
                '</table>';
        }
        $body =
            '<h1>' .
            self::e($d['title']) .
            ($d['title_en'] ? '<br>' . self::e($d['title_en']) : '') .
            '</h1>' .
            ($d['number'] ? '<p>' . self::e($d['number']) . '</p>' : '');
        if ($d['title_en']) {
            $body .= '<table class="two">';
            foreach ($d['clauses'] as $c) {
                $body .=
                    '<tr><td><b>' .
                    self::e($c['title']) .
                    '</b><br>' .
                    ($c['text'] === null ? $prices : self::e($c['text'])) .
                    '</td><td><b>' .
                    self::e($c['title_en']) .
                    '</b><br>' .
                    self::e($c['text_en']) .
                    '</td></tr>';
            }
            $body .= '</table>';
        } else {
            foreach ($d['clauses'] as $c) {
                $body .=
                    '<h2>' .
                    self::e($c['title']) .
                    '</h2>' .
                    ($c['text'] === null ? $prices : '<p>' . self::e($c['text']) . '</p>');
            }
        }
        if ($d['signers']) {
            $body .=
                '<div class="sign">' .
                implode(
                    '',
                    array_map(
                        fn($s) => '<div>' . self::ltr($s) . '<br>' . self::ltr($d['signed']) . '</div>',
                        $d['signers'],
                    ),
                ) .
                '</div>';
        }

        return self::page(
            $d['lang'],
            'h1{text-align:center}th,td{border:1px solid #888}.two>tbody>tr>td{width:50%}',
            $body,
        );
    }

    private static function text(array $d): string
    {
        $body = '<h1>' . self::e($d['title']) . '</h1><p class="small">' . self::e($d['subtitle']) . '</p>';
        foreach ($d['sections'] as [$title, $text]) {
            $body .= '<h2>' . self::e($title) . '</h2><p>' . self::e($text) . '</p>';
        }

        return self::page($d['lang'] ?? 'en', '', $body);
    }
}

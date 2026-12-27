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
            'invoice' => self::renderInvoice($data, $doc['render'] === 'scan'),
            'note' => self::renderNote($data),
            'contract' => self::renderContract($data),
            'text' => self::renderText($data),
        };
    }

    private static function renderPage(string $lang, string $css, string $body): string
    {
        $dir = Languages::getDirection($lang);
        $base =
            '@page{size:A4;margin:16mm}*{box-sizing:border-box}body{margin:0;font:13px/1.55 ' .
            Languages::getFonts($lang) .
            ',sans-serif;color:#111}' .
            'h1{font-size:23px;margin:0 0 16px}h2{font-size:14px;margin:16px 0 4px;break-after:avoid}p{margin:0 0 6px}table{width:100%;border-collapse:collapse;margin:16px 0}th,td{padding:6px 8px;text-align:start;vertical-align:top}.n{text-align:end;white-space:nowrap}' .
            '.head{display:flex;justify-content:space-between;gap:20px;padding-bottom:10px;margin-bottom:12px}.head>div{flex:1}.sum{margin-inline-start:auto;width:60%}.big td{font-weight:700;font-size:15px}.small{font-size:11px;color:#555}.sign{display:flex;gap:40px;margin-top:36px;break-inside:avoid}.sign>div{flex:1;border-top:1px solid #333;padding-top:6px}' .
            '.hand{color:#1b3f9c;font-style:italic;font-size:16px;margin-top:14px}.stamp{position:absolute;right:70px;top:760px;border:3px solid #b3261e;color:#b3261e;border-radius:8px;padding:8px 16px;font-weight:700;font-size:18px;transform:rotate(-9deg);opacity:.75}';

        return "<!DOCTYPE html><html lang=\"$lang\" dir=\"$dir\"><head><meta charset=\"utf-8\"><title>Synthetic demo document</title><style>$base$css</style></head><body>$body</body></html>";
    }

    private static function escape(?string $text): string
    {
        return htmlspecialchars((string) $text, ENT_QUOTES);
    }

    /** Numbers, codes and Latin names inside right-to-left text. */
    private static function wrapLtr(?string $text): string
    {
        return '<bdi>' . self::escape($text) . '</bdi>';
    }

    private static function renderParties(array $d): string
    {
        $l = $d['labels'];
        $p = $d['party'];
        $c = $d['company'];

        return '<div class="head"><div><b>' .
            self::escape($l['supplier']) .
            '</b><br>' .
            self::wrapLtr($p['name']) .
            ($p['name'] !== $p['latin'] && ($d['is_bilingual'] ?? false) ? '<br>' . self::wrapLtr($p['latin']) : '') .
            '<br>' .
            self::wrapLtr($p['address']) .
            '<br>' .
            self::escape($l['tax']) .
            ': ' .
            self::wrapLtr($p['tax_number']) .
            '</div>' .
            '<div><b>' .
            self::escape($l['customer']) .
            '</b><br>' .
            self::wrapLtr($c['name']) .
            '<br>' .
            self::wrapLtr($c['address']) .
            '<br>' .
            self::escape($l['tax']) .
            ': ' .
            self::wrapLtr($c['tax']) .
            '</div></div>';
    }

    /** @param array<string, ?string> $pairs */
    private static function renderFacts(array $pairs): string
    {
        $html = '';
        foreach ($pairs as $label => $value) {
            $html .= $value === null ? '' : '<div>' . self::escape($label) . ': ' . self::wrapLtr($value) . '</div>';
        }

        return $html;
    }

    private static function renderInvoice(array $d, bool $isScan): string
    {
        $l = $d['labels'];
        $n = fn(float $v) => self::wrapLtr(Format::formatNumber($v, $d['lang'], 2, $d['digits']));
        $date = fn(string $v) => Format::formatDate($v, $d['lang'], $d['digits']);
        $rows = '';
        foreach ($d['lines'] as $line) {
            $name =
                self::escape($line['description']) .
                ($d['is_bilingual'] ? '<br><span class="small">' . self::escape($line['en']) . '</span>' : '');
            $rows .=
                "<tr><td>$name</td><td class=\"n\">" .
                self::wrapLtr(Format::formatQuantity($line['qty'], $d['lang'], $d['digits'])) .
                '</td><td>' .
                self::escape($l['units'][$line['unit']]) .
                "</td><td class=\"n\">{$n($line['price'])}</td><td class=\"n\">{$n($line['amount'])}</td></tr>";
        }
        $body =
            '<h1>' .
            self::escape($l['invoice']) .
            '</h1>' .
            self::renderParties($d) .
            self::renderFacts([
                $l['number'] => $d['number'],
                $l['date'] => $date($d['date']),
                $l['due'] => $date($d['due']),
                $l['order'] => $d['order_number'],
                $l['note'] => $d['notes'][0]['number'] ?? null,
                $l['period'] => $d['service'] ? $date($d['service'][0]) . ' – ' . $date($d['service'][1]) : null,
            ]) .
            '<table><tr><th>' .
            self::escape($l['item']) .
            '</th><th class="n">' .
            self::escape($l['qty']) .
            '</th><th>' .
            self::escape($l['unit']) .
            '</th><th class="n">' .
            self::escape($l['price']) .
            '</th><th class="n">' .
            self::escape($l['amount']) .
            "</th></tr>$rows</table>" .
            '<table class="sum"><tr><td>' .
            self::escape($l['subtotal']) .
            "</td><td class=\"n\">{$n($d['subtotal'])}</td></tr><tr><td>" .
            self::escape($l['vat']) .
            "</td><td class=\"n\">{$n($d['vat'])}</td></tr><tr class=\"big\"><td>" .
            self::escape($l['total']) .
            "</td><td class=\"n\">{$n($d['total'])}</td></tr></table>" .
            '<p>' .
            self::escape($l['bank']) .
            ': ' .
            self::wrapLtr($d['party']['bank_account']) .
            '</p><p class="small">' .
            self::escape($l['currency']) .
            '</p>' .
            ($d['footnote']
                ? '<p class="small" style="font-size:8px;margin-top:60px">' . self::escape($d['footnote']) . '</p>'
                : '');
        if ($isScan) {
            $body =
                '<div style="padding:60px">' .
                $body .
                '</div><div class="stamp">MERIDIAN HABITAT GROUP<br>RECEIVED</div>';
        }

        return self::renderPage($d['lang'], self::LAYOUTS[$d['layout']], $body);
    }

    private static function renderNote(array $d): string
    {
        $l = $d['labels'];
        $q = fn(float $v) => self::wrapLtr(Format::formatQuantity($v, $d['lang']));
        $rows = '';
        foreach ($d['rows'] as $row) {
            $rows .=
                '<tr><td>' .
                self::escape($row['description']) .
                '</td><td>' .
                self::escape($l['units'][$row['unit']]) .
                "</td><td class=\"n\">{$q($row['ordered'])}</td><td class=\"n\">{$q($row['delivered'])}</td></tr>";
        }

        return self::renderPage(
            $d['lang'],
            self::LAYOUTS[$d['layout']],
            '<h1>' .
                self::escape($l['delivery']) .
                '</h1>' .
                self::renderParties($d) .
                self::renderFacts([
                    $l['number'] => $d['number'],
                    $l['date'] => Format::formatDate($d['date'], $d['lang']),
                    $l['order'] => $d['order_number'],
                    $l['site'] => 'Tessarin Towers, 88 Lantern Road, Tessarin',
                ]) .
                '<table><tr><th>' .
                self::escape($l['item']) .
                '</th><th>' .
                self::escape($l['unit']) .
                '</th><th class="n">' .
                self::escape($l['ordered']) .
                '</th><th class="n">' .
                self::escape($l['delivered']) .
                "</th></tr>$rows</table>" .
                '<p>' .
                self::escape($l['remarks']) .
                ': ' .
                self::escape($d['remark']) .
                '</p>' .
                ($d['hand'] ? '<p class="hand"><bdi>' . self::escape($d['hand']) . '</bdi></p>' : '') .
                '<div class="sign"><div>' .
                self::escape($l['driver']) .
                '</div><div>' .
                self::escape($l['received']) .
                ': ' .
                self::wrapLtr($d['receiver'][$d['lang'] === 'ru' ? 'native' : 'name']) .
                '</div></div>',
        );
    }

    private static function renderContract(array $d): string
    {
        $prices = '';
        if ($d['prices']) {
            $prices =
                '<table><tr>' .
                implode('', array_map(fn($h) => '<th>' . self::escape($h) . '</th>', $d['prices']['head'])) .
                '</tr>' .
                implode(
                    '',
                    array_map(
                        fn($r) => '<tr>' .
                            implode('', array_map(fn($c) => '<td>' . self::escape($c) . '</td>', $r)) .
                            '</tr>',
                        $d['prices']['rows'],
                    ),
                ) .
                '</table>';
        }
        $body =
            '<h1>' .
            self::escape($d['title']) .
            ($d['title_en'] ? '<br>' . self::escape($d['title_en']) : '') .
            '</h1>' .
            ($d['number'] ? '<p>' . self::escape($d['number']) . '</p>' : '');
        if ($d['title_en']) {
            $body .= '<table class="two">';
            foreach ($d['clauses'] as $c) {
                $body .=
                    '<tr><td><b>' .
                    self::escape($c['title']) .
                    '</b><br>' .
                    ($c['text'] === null ? $prices : self::escape($c['text'])) .
                    '</td><td><b>' .
                    self::escape($c['title_en']) .
                    '</b><br>' .
                    self::escape($c['text_en']) .
                    '</td></tr>';
            }
            $body .= '</table>';
        } else {
            foreach ($d['clauses'] as $c) {
                $body .=
                    '<h2>' .
                    self::escape($c['title']) .
                    '</h2>' .
                    ($c['text'] === null ? $prices : '<p>' . self::escape($c['text']) . '</p>');
            }
        }
        if ($d['signers']) {
            $body .=
                '<div class="sign">' .
                implode(
                    '',
                    array_map(
                        fn($s) => '<div>' . self::wrapLtr($s) . '<br>' . self::wrapLtr($d['signed']) . '</div>',
                        $d['signers'],
                    ),
                ) .
                '</div>';
        }

        return self::renderPage(
            $d['lang'],
            'h1{text-align:center}th,td{border:1px solid #888}.two>tbody>tr>td{width:50%}',
            $body,
        );
    }

    private static function renderText(array $d): string
    {
        $body = '<h1>' . self::escape($d['title']) . '</h1><p class="small">' . self::escape($d['subtitle']) . '</p>';
        foreach ($d['sections'] as [$title, $text]) {
            $body .= '<h2>' . self::escape($title) . '</h2><p>' . self::escape($text) . '</p>';
        }

        return self::renderPage($d['lang'] ?? 'en', '', $body);
    }
}

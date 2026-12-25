<?php

namespace App\Import;

use App\Support\Language;
use App\Support\Text;
use DOMDocument;
use DOMElement;
use DOMXPath;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use RuntimeException;
use ZBateson\MailMimeParser\Header\HeaderConsts;
use ZBateson\MailMimeParser\MailMimeParser;
use ZipArchive;

/** Extracts text from every supported format. */
final class Reader
{
    /** Values of electronic invoices by the names that suppliers use for them. */
    private const XML_FIELDS = [
        'number' => ['number', 'inv_no', 'id'], 'date' => ['issuedate', 'inv_date', 'date'], 'due' => ['duedate', 'due'],
        'order' => ['orderreference', 'po'], 'note' => ['deliverynotereference', 'dn', 'delivery_note'],
        'service_from' => ['period_from', 'from', 'periodstart', 'start'], 'service_to' => ['period_to', 'to', 'periodend', 'end'],
        'subtotal' => ['net', 'nettotal', 'subtotal', 'nettamount', 'netamount'], 'vat' => ['vat', 'vat_10', 'tax', 'vatamount', 'taxamount'], 'total' => ['total', 'gross', 'grandtotal', 'totalamount', 'payable'],
        'supplier' => ['supplier'], 'supplier_tax' => ['supplier_tax_no'], 'customer' => ['customer'], 'customer_tax' => ['customer_tax_no'],
    ];

    private const XML_LINE = [
        'description' => ['description', 'text', 'item'], 'quantity' => ['quantity', 'qty', 'q'], 'unit' => ['uom', 'u', 'unit'],
        'unit_price' => ['unitprice', 'price', 'p'], 'amount' => ['amount', 'sum', 'a'],
    ];

    public function read(string $file): Content
    {
        if (filesize($file) > config('demo.import.max_file_bytes')) {
            throw new RuntimeException('The file is too large');
        }

        return match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
            'pdf' => $this->pdf($file),
            'docx' => $this->word($file),
            'xlsx', 'csv' => $this->sheet($file),
            'eml' => $this->email($file),
            'xml' => $this->xml($file),
            default => throw new RuntimeException('This file format is not supported'),
        };
    }

    private function pdf(string $file): Content
    {
        $content = new Content;
        $pdf = new Pdfium($file);
        $count = $pdf->pageCount();
        if ($count > config('demo.import.max_pages')) {
            throw new RuntimeException('The document has too many pages');
        }
        $confidence = [];
        for ($i = 0; $i < $count; $i++) {
            $page = $pdf->page($i);
            $words = $straight = array_values(array_filter(array_map(fn ($w) => [Text::clean($w[0]), ...array_slice($w, 1)], $page['words']), fn ($w) => $w[0] !== ''));
            // A page with almost no text is a scan.
            if (mb_strlen(implode('', array_column($words, 0))) < 20) {
                $image = tempnam(sys_get_temp_dir(), 'page').'.bmp';
                try {
                    $pdf->image($i, Ocr::DPI, $image);
                    $scan = (new Ocr)->read($image);
                } finally {
                    @unlink($image);
                    @unlink(substr($image, 0, -4));
                }
                [$words, $straight] = array_map(fn ($list) => array_map(fn ($w) => [Text::clean($w[0]), ...array_slice($w, 1)], $list), [$scan['words'], $scan['straight']]);
                $confidence[] = $scan['confidence'];
            }
            // The text follows the straightened rows, but the positions must fit the page as it is.
            $places = [];
            foreach ($straight as $n => $word) {
                $straight[$n][5] = $n;
            }
            [$text, $positions, $order] = Layout::text($straight, $confidence !== []);
            foreach ($positions as $n => [$start, $length]) {
                $word = $words[$order[$n]];
                $places[] = [$start, $length, round($word[1], 1), round($word[2], 1), round($word[3], 1), round($word[4], 1)];
            }
            $content->pages[] = ['text' => $text, 'width' => $page['width'], 'height' => $page['height'], 'words' => $places, 'rows' => Layout::rows($straight)];
        }
        if ($confidence) {
            $content->ocrConfidence = round(array_sum($confidence) / count($confidence), 1);
        }

        return $content;
    }

    private function word(string $file): Content
    {
        $xml = $this->fromZip($file, 'word/document.xml');
        $dom = $this->dom($xml);
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $lines = [];
        $rows = [];
        $paragraph = function (DOMElement $p) use ($xpath): string {
            $text = '';
            foreach ($xpath->query('.//w:t[not(ancestor::w:del)] | .//w:tab[ancestor::w:r] | .//w:br', $p) as $node) {
                $text .= match ($node->localName) {
                    't' => $node->textContent, 'tab' => ' ', default => "\n"
                };
            }

            return trim(Text::clean($text));
        };
        foreach ($xpath->query('/w:document/w:body/*') as $block) {
            if ($block->localName === 'p') {
                $lines[] = $paragraph($block);
            } elseif ($block->localName === 'tbl') {
                foreach ($xpath->query('./w:tr', $block) as $tr) {
                    $cells = [];
                    foreach ($xpath->query('./w:tc', $tr) as $tc) {
                        $cells[] = implode("\n", array_filter(array_map($paragraph, iterator_to_array($xpath->query('.//w:p', $tc), false)), fn ($t) => $t !== ''));
                    }
                    // Two languages side by side: each cell is a text of its own.
                    if (max(array_map(mb_strlen(...), $cells) ?: [0]) > 90) {
                        array_push($lines, ...$cells);
                    } else {
                        $cells = array_map(fn ($c) => str_replace("\n", ' / ', $c), $cells);
                        $rows[] = $cells;
                        $lines[] = implode(' | ', $cells);
                    }
                }
            }
        }
        $content = new Content;
        $content->addTextPage(implode("\n", array_filter($lines, fn ($l) => $l !== '')), $rows);

        return $content;
    }

    private function sheet(string $file): Content
    {
        $reader = IOFactory::createReaderForFile($file, [IOFactory::READER_XLSX, IOFactory::READER_CSV]);
        $reader->setReadDataOnly(false);
        if ($reader instanceof Xlsx) {
            $this->checkZip($file);
        }
        $book = $reader->load($file);
        $content = new Content;
        foreach ($book->getAllSheets() as $sheet) {
            if ($sheet->getHighestDataRow() > 20000) {
                throw new RuntimeException('The table has too many rows');
            }
            $rows = [];
            // Formulas are not calculated; the value saved in the file is used.
            foreach ($sheet->toArray('', false, true, false) as $row) {
                // Spreadsheet programs can store 853.71 as 853.71000000000004.
                $row = array_map(fn ($v) => preg_match('/^-?\d+\.\d{9,}$/', (string) $v) ? (string) json_encode(round((float) $v, 8)) : trim(Text::clean((string) $v)), $row);
                while ($row && end($row) === '') {
                    array_pop($row);
                }
                $row && $rows[] = $row;
            }
            $rows && $content->addTextPage(implode("\n", array_map(fn ($r) => implode(' | ', $r), $rows)), $rows);
        }

        return $content;
    }

    private function email(string $file): Content
    {
        $handle = fopen($file, 'r');
        $mail = (new MailMimeParser)->parse($handle, true);
        $body = $mail->getTextContent();
        if ($body === null) {
            $body = html_entity_decode(strip_tags(preg_replace('#<(br|/p|/div)[^>]*>#i', "\n", $mail->getHtmlContent() ?? '')), ENT_QUOTES | ENT_HTML5);
        }
        $header = fn (string $name) => trim(Text::clean((string) $mail->getHeaderValue($name)));
        $date = $mail->getHeader(HeaderConsts::DATE)?->getDateTime();
        $content = new Content;
        $content->title = $header(HeaderConsts::SUBJECT);
        $content->fields = ['date' => $date?->format('Y-m-d'), 'from' => $header(HeaderConsts::FROM), 'to' => $header(HeaderConsts::TO)];
        $content->ownWords = $content->title."\n".Text::clean((string) $body);
        $content->addTextPage(trim("From: {$content->fields['from']}\nTo: {$content->fields['to']}\nDate: ".($date?->format('Y-m-d H:i'))."\nSubject: {$content->title}\n\n".trim(Text::clean((string) $body))));

        return $content;
    }

    private function xml(string $file): Content
    {
        $dom = $this->dom(file_get_contents($file));
        $content = new Content;
        $values = [];
        $lines = [];
        $text = [];
        $this->walk($dom->documentElement, '', $values, $lines, $text);
        foreach (self::XML_FIELDS as $field => $names) {
            foreach ($names as $name) {
                if (isset($values[$name])) {
                    $content->fields[$field] = $values[$name];
                    break;
                }
            }
        }
        if (isset(Language::NAMES[$values['language'] ?? ''])) {
            $content->language = $values['language'];
        }
        foreach ([['supplier', 'seller', 's'], ['customer', 'buyer', 'c']] as [$role, $long, $short]) {
            $content->fields[$role] ??= $values["$long/name"] ?? $values["$short/name"] ?? null;
            $content->fields[$role.'_tax'] ??= $values["$long/taxnumber"] ?? $values["$short/tax"] ?? null;
        }
        $content->fields['lines'] = array_map(function (array $line) {
            $result = [];
            foreach (self::XML_LINE as $field => $names) {
                foreach ($names as $name) {
                    if (isset($line[$name])) {
                        $result[$field] = $line[$name];
                        break;
                    }
                }
            }

            return $result;
        }, $lines);
        $content->ownWords = implode("\n", [$content->fields['supplier'] ?? '', ...array_column($content->fields['lines'], 'description')]);
        $content->addTextPage(implode("\n", $text));

        return $content;
    }

    /** Collects the values of an XML file and writes it as readable text. */
    private function walk(DOMElement $element, string $party, array &$values, array &$lines, array &$text): void
    {
        $name = strtolower($element->localName);
        $children = array_values(array_filter(iterator_to_array($element->childNodes), fn ($n) => $n instanceof DOMElement));
        $attributes = [];
        foreach ($element->attributes as $attribute) {
            $attributes[strtolower($attribute->nodeName)] = trim(Text::clean($attribute->value));
        }

        if (in_array($name, ['line', 'item', 'l'], true) && ($children || count($attributes) > 2)) {
            $line = $attributes;
            $parts = array_map(fn ($k, $v) => "$k: $v", array_keys($attributes), $attributes);
            foreach ($children as $child) {
                $value = trim(Text::clean($child->textContent));
                $line[strtolower($child->localName)] = $value;
                if ($unit = $child->getAttribute('unit')) {
                    $line['uom'] = $unit;
                    $value .= " $unit";
                }
                $parts[] = "{$child->localName}: $value";
            }
            $lines[] = $line;
            $text[] = implode(' | ', $parts);

            return;
        }
        if ($name === 'party') {
            $party = strtolower($attributes['role'] ?? '');
        } elseif (in_array($name, ['seller', 'buyer', 'supplier', 'customer'], true) && $children) {
            $party = $name;
        }
        foreach ($attributes as $key => $value) {
            $values[$party !== '' ? "$party/$key" : $key] ??= $value;
        }
        if ($attributes && $name !== 'invoice') {
            $text[] = $element->localName.': '.implode(' | ', array_map(fn ($k, $v) => "$k: $v", array_keys($attributes), $attributes));
        }
        if (! $children) {
            $value = trim(Text::clean($element->textContent));
            if ($value !== '') {
                $values[$party !== '' ? "$party/$name" : $name] ??= $value;
                $text[] = "{$element->localName}: $value";
            }

            return;
        }
        if (! $attributes && $element->parentNode instanceof DOMElement) {
            $text[] = $element->localName;
        }
        foreach ($children as $child) {
            $this->walk($child, $party, $values, $lines, $text);
        }
    }

    private function dom(string $xml): DOMDocument
    {
        // No document type: it could contain references to other files or expand to a huge text.
        if (stripos(substr($xml, 0, 10000), '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) {
            throw new RuntimeException('XML with a document type definition is not accepted');
        }
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (! $ok) {
            throw new RuntimeException('The XML is damaged');
        }

        return $dom;
    }

    private function checkZip(string $file): ZipArchive
    {
        $zip = new ZipArchive;
        if ($zip->open($file, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('The file cannot be opened');
        }
        $size = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $size += $zip->statIndex($i)['size'];
        }
        if ($size > 300 * 1024 * 1024) {
            throw new RuntimeException('The unpacked file is too large');
        }

        return $zip;
    }

    private function fromZip(string $file, string $entry): string
    {
        $content = $this->checkZip($file)->getFromName($entry);

        return $content !== false ? $content : throw new RuntimeException('The file is damaged');
    }
}

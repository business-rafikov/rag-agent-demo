<?php

declare(strict_types=1);

namespace Generator;

use DateTimeImmutable;
use DateTimeZone;
use DOMDocument;
use DOMElement;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use RuntimeException;
use ZipArchive;

/** Writes the files. The same seed gives the same bytes, so times and random IDs are fixed. */
final class Files
{
    private const TIME = 1735689600; // 2025-01-01

    public function __construct(
        private readonly World $world,
        private readonly string $target,
        private readonly string $work,
    ) {
        Settings::setOutputEscapingEnabled(true);
    }

    public function write(int $parallel): void
    {
        $jobs = [];
        $scans = [];
        foreach ($this->world->docs as $name => $doc) {
            $path = "$this->target/{$doc['path']}";
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0755, true);
            }
            if (is_file($path)) {
                throw new RuntimeException("Two documents use the path {$doc['path']}");
            }
            touch($path);
            match ($doc['render']) {
                'pdf' => ($jobs[] = ['html' => Html::render($doc), 'out' => $path, 'mode' => 'pdf']),
                'scan' => ($jobs[] = [
                    'html' => Html::render($doc),
                    'out' => ($scans[$name] = "$this->work/$name.png"),
                    'mode' => 'png',
                ]),
                'docx' => $this->docx($doc, $path),
                'xlsx' => $this->xlsx($doc['data'], $path),
                'csv' => $this->csv($doc['data'], $path),
                'xml' => $this->xml($doc['data'], $path),
                'eml' => $this->eml($doc, $path),
            };
        }
        Chromium::run($jobs, $this->work, $parallel);
        foreach ($jobs as $job) {
            if ($job['mode'] === 'pdf') {
                $pdf = file_get_contents($job['out']);
                file_put_contents(
                    $job['out'],
                    preg_replace(
                        "/\/(CreationDate|ModDate) \(D:\d{14}\+00'00'\)/",
                        "/$1 (D:20250101000000+00'00')",
                        $pdf,
                    ),
                );
            }
        }
        foreach ($scans as $name => $png) {
            $this->scan($name, $png, "$this->target/{$this->world->docs[$name]['path']}");
        }
    }

    /** Turns a clean page image into a crooked, noisy scan inside a PDF without text. */
    private function scan(string $name, string $png, string $path): void
    {
        $r = new Random($this->world->seed, "scan/$name");
        $image = imagecreatefrompng($png);
        [$width, $height] = [imagesx($image), imagesy($image)];
        $angle = ($r->int(4, 14) / 10) * ($r->chance(50) ? 1 : -1);
        $turned = imagerotate($image, $angle, imagecolorallocate($image, 244, 243, 238));
        $page = imagecreatetruecolor($width, $height);
        imagecopy(
            $page,
            $turned,
            0,
            0,
            intdiv(imagesx($turned) - $width, 2),
            intdiv(imagesy($turned) - $height, 2),
            $width,
            $height,
        );
        imagefilter($page, IMG_FILTER_GAUSSIAN_BLUR);
        imagefilter($page, IMG_FILTER_BRIGHTNESS, -$r->int(4, 14));
        for ($i = 0; $i < 45000; $i++) {
            $grey = $r->int(150, 235);
            imagesetpixel(
                $page,
                $r->int(0, $width - 1),
                $r->int(0, $height - 1),
                imagecolorallocate($page, $grey, $grey, $grey),
            );
        }
        for ($i = 0; $i < 60; $i++) {
            imagefilledellipse(
                $page,
                $r->int(0, $width),
                $r->int(0, $height),
                $r->int(1, 3),
                $r->int(1, 3),
                imagecolorallocate($page, 90, 90, 90),
            );
        }
        ob_start();
        imagejpeg($page, null, 72);
        $jpeg = ob_get_clean();

        $content = 'q 595 0 0 842 0 0 cm /Im0 Do Q';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /XObject << /Im0 4 0 R >> >> /Contents 5 0 R >>',
            "<< /Type /XObject /Subtype /Image /Width $width /Height $height /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length " .
            strlen($jpeg) .
            " >>\nstream\n$jpeg\nendstream",
            '<< /Length ' . strlen($content) . " >>\nstream\n$content\nendstream",
            '<< /Title (Synthetic demo document) >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = '';
        foreach ($objects as $i => $object) {
            $offsets .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= $i + 1 . " 0 obj\n$object\nendobj\n";
        }
        $start = strlen($pdf);
        file_put_contents(
            $path,
            $pdf .
                "xref\n0 7\n0000000000 65535 f \n{$offsets}trailer\n<< /Size 7 /Root 1 0 R /Info 6 0 R >>\nstartxref\n$start\n%%EOF\n",
        );
    }

    private function clauseCell(Table $table, string $title, ?string $text): void
    {
        $cell = $table->addCell(4600);
        $cell->addText($title, ['bold' => true]);
        if ($text !== null && $text !== '') {
            $cell->addText($text);
        }
    }

    private function docx(array $doc, string $path): void
    {
        $d = $doc['data'];
        $lang = $d['lang'] ?? 'en';
        $rtl = Languages::isRtl($lang);
        $word = new PhpWord();
        $word->setDefaultFontName(Languages::font($lang));
        $word->setDefaultFontSize(11);
        $info = $word->getDocInfo();
        $info
            ->setCreator('Synthetic demo dataset')
            ->setLastModifiedBy('Synthetic demo dataset')
            ->setTitle('Synthetic demo document')
            ->setCreated(self::TIME)
            ->setModified(self::TIME);
        $font = fn(array $more = []) => $more + ($rtl ? ['rtl' => true] : []);
        $line = fn(array $more = []) => $more + ($rtl ? ['bidi' => true] : []);
        $word->addTitleStyle(1, $font(['bold' => true, 'size' => 18]), $line(['spaceAfter' => 200]));
        $word->addTitleStyle(
            2,
            $font(['bold' => true, 'size' => 12]),
            $line(['spaceBefore' => 200, 'spaceAfter' => 60]),
        );
        $section = $word->addSection();
        $section->addTitle($d['title'], 1);
        if ($d['title_en'] ?? null) {
            $section->addTitle($d['title_en'], 1);
        }
        foreach ([$d['number'] ?? null, $d['subtitle'] ?? null] as $text) {
            if ($text) {
                $section->addText($text, $font(), $line());
            }
        }
        $style =
            ['borderSize' => 6, 'borderColor' => '888888', 'cellMargin' => 80] + ($rtl ? ['bidiVisual' => true] : []);
        $prices = function ($container) use ($d, $style, $font, $line): void {
            $table = $container->addTable($style);
            foreach ([$d['prices']['head'], ...$d['prices']['rows']] as $i => $row) {
                $table->addRow();
                foreach ($row as $cell) {
                    $table->addCell(2800)->addText($cell, $font($i ? [] : ['bold' => true]), $line());
                }
            }
        };
        $clauses = $d['clauses'] ?? array_map(fn($s) => ['title' => $s[0], 'text' => $s[1]], $d['sections'] ?? []);
        if ($d['title_en'] ?? null) {
            $table = $section->addTable($style);
            foreach ($clauses as $c) {
                $table->addRow();
                $this->clauseCell($table, $c['title'], $c['text']);
                $this->clauseCell($table, $c['title_en'], $c['text_en']);
                foreach ($c['text'] === null ? $d['prices']['rows'] : [] as $row) {
                    $table->addRow();
                    $table->addCell(4600)->addText($row[0]);
                    $table->addCell(4600)->addText("$row[2] / $row[1]");
                }
            }
        } else {
            foreach ($clauses as $c) {
                $section->addTitle($c['title'], 2);
                $c['text'] === null ? $prices($section) : $section->addText($c['text'], $font(), $line());
            }
        }
        foreach ($d['signers'] ?? [] as $signer) {
            $section->addTextBreak();
            $section->addText('____________________', $font(), $line());
            $section->addText($signer, $font(), $line());
            $section->addText($d['signed'], $font(), $line());
        }
        IOFactory::createWriter($word, 'Word2007')->save($path);
        $this->fixZip($path);
    }

    private function xlsx(array $d, string $path): void
    {
        $book = new Spreadsheet();
        $book
            ->getProperties()
            ->setCreator('Synthetic demo dataset')
            ->setLastModifiedBy('Synthetic demo dataset')
            ->setTitle('Synthetic demo document')
            ->setCreated(self::TIME)
            ->setModified(self::TIME);
        $sheet = $book->getActiveSheet()->setTitle('Prices')->setRightToLeft($d['rtl']);
        $sheet->fromArray([[$d['supplier']], [$d['latin']], ['Valid from', $d['from']], [], $d['head'], ...$d['rows']]);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A5:D5')->getFont()->setBold(true);
        $sheet
            ->getStyle('D6:D' . (5 + count($d['rows'])))
            ->getNumberFormat()
            ->setFormatCode('#,##0.00');
        foreach (['A' => 34, 'B' => 30, 'C' => 14, 'D' => 20] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        new Xlsx($book)->save($path);
        $this->fixZip($path);
    }

    private function csv(array $d, string $path): void
    {
        $file = fopen($path, 'w');
        foreach ([[$d['supplier'], $d['latin']], ['Valid from', $d['from']], $d['head'], ...$d['rows']] as $row) {
            fputcsv($file, $row, ';', '"', '');
        }
        fclose($file);
    }

    private function eml(array $doc, string $path): void
    {
        $d = $doc['data'];
        $header = fn(string $text) => preg_match('/^[\x20-\x7e]*$/', $text)
            ? $text
            : implode(
                "\r\n ",
                array_map(fn($part) => '=?UTF-8?B?' . base64_encode($part) . '?=', mb_str_split($text, 12)),
            );
        $address = fn(array $a) => (preg_match('/^[\x20-\x7e]*$/', $a[0]) ? "\"$a[0]\"" : $header($a[0])) . " <$a[1]>";
        $headers = [
            'Date' => new DateTimeImmutable("{$doc['date']} {$d['time']}", new DateTimeZone('UTC'))->format(
                DATE_RFC2822,
            ),
            'From' => $address($d['from']),
            'To' => $address($d['to']),
            'Cc' => $d['cc'] ? $address($d['cc']) : null,
            'Subject' => $header($d['subject']),
            'Message-ID' => "<{$d['id']}@mail.example>",
            'X-Synthetic-Data' => 'yes',
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Transfer-Encoding' => 'base64',
        ];
        $text = '';
        foreach (array_filter($headers) as $name => $value) {
            $text .= "$name: $value\r\n";
        }
        file_put_contents($path, "$text\r\n" . chunk_split(base64_encode(str_replace("\n", "\r\n", $d['body']))));
    }

    /** Three invented formats, as different suppliers would use. */
    private function xml(array $d, string $path): void
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;
        $dom->appendChild($dom->createComment(' Synthetic demo document '));
        $add = function ($parent, string $name, mixed $value = null, array $attributes = []) use ($dom): DOMElement {
            $node = $dom->createElement($name);
            if ($value !== null) {
                $node->appendChild(
                    $dom->createTextNode(is_float($value) ? number_format($value, 2, '.', '') : (string) $value),
                );
            }
            foreach ($attributes as $key => $attribute) {
                $node->setAttribute(
                    $key,
                    is_float($attribute) ? number_format($attribute, 2, '.', '') : (string) $attribute,
                );
            }

            return $parent->appendChild($node);
        };
        $p = $d['party'];
        $c = $d['company'];
        $tax = $d['omit'] === 'supplier_tax' ? null : $p['tax_number'];
        $note = $d['notes'][0]['number'] ?? null;

        if ($d['xml'] === 'nested') {
            $root = $add($dom, 'Invoice', null, ['version' => '2.1', 'language' => $d['lang']]);
            $head = $add($root, 'Header');
            $add($head, 'Number', $d['number']);
            $add($head, 'IssueDate', $d['date']);
            $add($head, 'DueDate', $d['due']);
            $add($head, 'Currency', 'VCR');
            $add($head, 'OrderReference', $d['order_number']);
            $note && $add($head, 'DeliveryNoteReference', $note);
            foreach (
                ['Seller' => [$p['name'], $tax, $p['address']], 'Buyer' => [$c['name'], $c['tax'], $c['address']]] as $role => [$name, $number, $address]
            ) {
                $party = $add($root, $role);
                $add($party, 'Name', $name);
                $number && $add($party, 'TaxNumber', $number);
                $add($party, 'Address', $address);
            }
            $lines = $add($root, 'Lines');
            foreach ($d['lines'] as $i => $line) {
                $row = $add($lines, 'Line', null, ['no' => $i + 1]);
                $add($row, 'Description', $line['description']);
                $add($row, 'Quantity', $line['qty'], ['unit' => $line['unit']]);
                $add($row, 'UnitPrice', (float) $line['price']);
                $add($row, 'Amount', (float) $line['amount']);
            }
            $totals = $add($root, 'Totals');
            $add($totals, 'Net', (float) $d['subtotal']);
            $add($totals, 'Tax', (float) $d['vat'], ['rate' => 10]);
            $add($totals, 'Payable', (float) $d['total']);
        } elseif ($d['xml'] === 'flat') {
            $root = $add($dom, 'einvoice');
            $fields = [
                'inv_no' => $d['number'],
                'inv_date' => new DateTimeImmutable($d['date'])->format('d.m.Y'),
                'due' => new DateTimeImmutable($d['due'])->format('d.m.Y'),
                'supplier' => $p['name'],
                'supplier_tax_no' => $tax,
                'customer' => $c['name'],
                'customer_tax_no' => $c['tax'],
                'po' => $d['order_number'],
                'period_from' => $d['service'][0] ?? null,
                'period_to' => $d['service'][1] ?? null,
                'delivery_note' => $note,
            ];
            foreach (array_filter($fields) as $name => $value) {
                $add($root, $name, $value);
            }
            foreach ($d['lines'] as $line) {
                $row = $add($root, 'item');
                foreach (
                    [
                        'text' => $line['description'],
                        'text_en' => $d['lang'] === 'en' ? null : $line['alt'],
                        'qty' => $line['qty'],
                        'uom' => $line['unit'],
                        'price' => (float) $line['price'],
                        'sum' => (float) $line['amount'],
                    ] as $name => $value
                ) {
                    $value !== null && $add($row, $name, $value);
                }
            }
            foreach (['net' => $d['subtotal'], 'vat_10' => $d['vat'], 'gross' => $d['total']] as $name => $value) {
                $value !== null && $add($root, $name, (float) $value);
            }
        } else {
            $root = $add($dom, 'Document', null, [
                'type' => 'INV',
                'id' => $d['number'],
                'date' => str_replace('-', '', $d['date']),
                'due' => str_replace('-', '', $d['due']),
                'cur' => 'VCR',
            ]);
            $add(
                $root,
                'Party',
                null,
                array_filter(['role' => 'S', 'name' => $p['name'], 'alt' => $p['latin'], 'tax' => $tax]),
            );
            $add($root, 'Party', null, ['role' => 'C', 'name' => $c['name'], 'tax' => $c['tax']]);
            $add(
                $root,
                'Ref',
                null,
                array_filter([
                    'po' => $d['order_number'],
                    'dn' => $note,
                    'from' => $d['service'][0] ?? null,
                    'to' => $d['service'][1] ?? null,
                ]),
            );
            foreach ($d['lines'] as $line) {
                $add($root, 'L', null, [
                    'item' => $line['description'],
                    'q' => $line['qty'],
                    'u' => $line['unit'],
                    'p' => (float) $line['price'],
                    'a' => (float) $line['amount'],
                ]);
            }
            $add($root, 'Sum', null, [
                'net' => (float) $d['subtotal'],
                'vat' => (float) $d['vat'],
                'total' => (float) $d['total'],
            ]);
        }
        $dom->save($path);
    }

    /** Word and Excel files are ZIP archives that contain the time of creation. */
    private function fixZip(string $path): void
    {
        $zip = new ZipArchive();
        $zip->open($path);
        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entries[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
        }
        $zip->close();
        unlink($path);
        $zip->open($path, ZipArchive::CREATE);
        foreach ($entries as $name => $content) {
            $zip->addFromString($name, $content);
            $zip->setMtimeName($name, self::TIME);
        }
        $zip->close();
    }
}

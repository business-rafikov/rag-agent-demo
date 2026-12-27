<?php

declare(strict_types=1);

namespace Generator;

use DateTimeImmutable;
use DateTimeZone;
use DOMDocument;
use DOMElement;
use DOMNode;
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

    public function write(): void
    {
        $pages = [];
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
                'pdf' => ($pages[$path] = Html::render($doc)),
                'scan' => ($scans[$name] = $path),
                'docx' => $this->saveDocx($doc, $path),
                'xlsx' => $this->saveXlsx($doc['data'], $path),
                'csv' => $this->saveCsv($doc['data'], $path),
                'xml' => $this->saveXml($doc['data'], $path),
                'eml' => $this->saveEml($doc, $path),
            };
        }
        Chromium::savePdf($pages, $this->work);
        foreach (array_keys($pages) as $path) {
            $pdf = preg_replace(
                "/\/(CreationDate|ModDate) \(D:\d{14}\+00'00'\)/",
                "/$1 (D:20250101000000+00'00')",
                file_get_contents($path),
            );
            file_put_contents($path, $pdf);
        }
        foreach ($scans as $name => $path) {
            Chromium::savePng(Html::render($this->world->docs[$name]), "$this->work/scan.png", $this->work);
            $this->saveScan($name, "$this->work/scan.png", $path);
            unlink("$this->work/scan.png");
        }
    }

    /** Turns a clean page image into a crooked, noisy scan inside a PDF without text. */
    private function saveScan(string $name, string $png, string $path): void
    {
        $r = new Random($this->world->seed, "scan/$name");
        $image = imagecreatefrompng($png);
        [$width, $height] = [imagesx($image), imagesy($image)];
        $angle = ($r->getInt(4, 14) / 10) * ($r->isDrawn(50) ? 1 : -1);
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
        imagefilter($page, IMG_FILTER_BRIGHTNESS, -$r->getInt(4, 14));
        for ($i = 0; $i < 45000; $i++) {
            $grey = $r->getInt(150, 235);
            imagesetpixel(
                $page,
                $r->getInt(0, $width - 1),
                $r->getInt(0, $height - 1),
                imagecolorallocate($page, $grey, $grey, $grey),
            );
        }
        for ($i = 0; $i < 60; $i++) {
            imagefilledellipse(
                $page,
                $r->getInt(0, $width),
                $r->getInt(0, $height),
                $r->getInt(1, 3),
                $r->getInt(1, 3),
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

    private function addClauseCell(Table $table, string $title, ?string $text): void
    {
        $cell = $table->addCell(4600);
        $cell->addText($title, ['bold' => true]);
        if ($text !== null && $text !== '') {
            $cell->addText($text);
        }
    }

    private function saveDocx(array $doc, string $path): void
    {
        $d = $doc['data'];
        $lang = $d['lang'] ?? 'en';
        $isRtl = Languages::isRtl($lang);
        $word = new PhpWord();
        $word->setDefaultFontName(Languages::getFont($lang));
        $word->setDefaultFontSize(11);
        $info = $word->getDocInfo();
        $info
            ->setCreator('Synthetic demo dataset')
            ->setLastModifiedBy('Synthetic demo dataset')
            ->setTitle('Synthetic demo document')
            ->setCreated(self::TIME)
            ->setModified(self::TIME);
        $font = fn(array $more = []) => $more + ($isRtl ? ['rtl' => true] : []);
        $line = fn(array $more = []) => $more + ($isRtl ? ['bidi' => true] : []);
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
            ['borderSize' => 6, 'borderColor' => '888888', 'cellMargin' => 80] + ($isRtl ? ['bidiVisual' => true] : []);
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
                $this->addClauseCell($table, $c['title'], $c['text']);
                $this->addClauseCell($table, $c['title_en'], $c['text_en']);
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

    private function saveXlsx(array $d, string $path): void
    {
        $book = new Spreadsheet();
        $book
            ->getProperties()
            ->setCreator('Synthetic demo dataset')
            ->setLastModifiedBy('Synthetic demo dataset')
            ->setTitle('Synthetic demo document')
            ->setCreated(self::TIME)
            ->setModified(self::TIME);
        $sheet = $book->getActiveSheet()->setTitle('Prices')->setRightToLeft($d['is_rtl']);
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

    private function saveCsv(array $d, string $path): void
    {
        $file = fopen($path, 'w');
        foreach ([[$d['supplier'], $d['latin']], ['Valid from', $d['from']], $d['head'], ...$d['rows']] as $row) {
            fputcsv($file, $row, ';', '"', '');
        }
        fclose($file);
    }

    private function saveEml(array $doc, string $path): void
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
    private function saveXml(array $d, string $path): void
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;
        $dom->appendChild($dom->createComment(' Synthetic demo document '));
        $tax = $d['omit'] === 'supplier_tax' ? null : $d['party']['tax_number'];
        match ($d['xml']) {
            'nested' => $this->addNestedXml($dom, $d, $tax),
            'flat' => $this->addFlatXml($dom, $d, $tax),
            'attributes' => $this->addAttributesXml($dom, $d, $tax),
        };
        $dom->save($path);
    }

    /** Adds an element. Amounts get two decimals. */
    private function addNode(DOMNode $parent, string $name, mixed $value = null, array $attributes = []): DOMElement
    {
        $text = fn(mixed $v) => is_float($v) ? number_format($v, 2, '.', '') : (string) $v;
        $dom = $parent instanceof DOMDocument ? $parent : $parent->ownerDocument;
        $node = $dom->createElement($name);
        if ($value !== null) {
            $node->appendChild($dom->createTextNode($text($value)));
        }
        foreach ($attributes as $key => $attribute) {
            $node->setAttribute($key, $text($attribute));
        }
        $parent->appendChild($node);

        return $node;
    }

    /** Adds one element for each value that is not empty. */
    private function addNodes(DOMNode $parent, array $values): void
    {
        foreach ($values as $name => $value) {
            if ($value !== null) {
                $this->addNode($parent, $name, $value);
            }
        }
    }

    private function addNestedXml(DOMDocument $dom, array $d, ?string $tax): void
    {
        $p = $d['party'];
        $c = $d['company'];
        $root = $this->addNode($dom, 'Invoice', null, ['version' => '2.1', 'language' => $d['lang']]);
        $this->addNodes($this->addNode($root, 'Header'), [
            'Number' => $d['number'],
            'IssueDate' => $d['date'],
            'DueDate' => $d['due'],
            'Currency' => 'VCR',
            'OrderReference' => $d['order_number'],
            'DeliveryNoteReference' => $d['notes'][0]['number'] ?? null,
        ]);
        $this->addNodes($this->addNode($root, 'Seller'), [
            'Name' => $p['name'],
            'TaxNumber' => $tax,
            'Address' => $p['address'],
        ]);
        $this->addNodes($this->addNode($root, 'Buyer'), [
            'Name' => $c['name'],
            'TaxNumber' => $c['tax'],
            'Address' => $c['address'],
        ]);
        $lines = $this->addNode($root, 'Lines');
        foreach ($d['lines'] as $i => $line) {
            $row = $this->addNode($lines, 'Line', null, ['no' => $i + 1]);
            $this->addNode($row, 'Description', $line['description']);
            $this->addNode($row, 'Quantity', $line['qty'], ['unit' => $line['unit']]);
            $this->addNode($row, 'UnitPrice', (float) $line['price']);
            $this->addNode($row, 'Amount', (float) $line['amount']);
        }
        $totals = $this->addNode($root, 'Totals');
        $this->addNode($totals, 'Net', (float) $d['subtotal']);
        $this->addNode($totals, 'Tax', (float) $d['vat'], ['rate' => 10]);
        $this->addNode($totals, 'Payable', (float) $d['total']);
    }

    private function addFlatXml(DOMDocument $dom, array $d, ?string $tax): void
    {
        $date = fn(string $value) => new DateTimeImmutable($value)->format('d.m.Y');
        $root = $this->addNode($dom, 'einvoice');
        $this->addNodes($root, [
            'inv_no' => $d['number'],
            'inv_date' => $date($d['date']),
            'due' => $date($d['due']),
            'supplier' => $d['party']['name'],
            'supplier_tax_no' => $tax,
            'customer' => $d['company']['name'],
            'customer_tax_no' => $d['company']['tax'],
            'po' => $d['order_number'],
            'period_from' => $d['service'][0] ?? null,
            'period_to' => $d['service'][1] ?? null,
            'delivery_note' => $d['notes'][0]['number'] ?? null,
        ]);
        foreach ($d['lines'] as $line) {
            $this->addNodes($this->addNode($root, 'item'), [
                'text' => $line['description'],
                'text_en' => $d['lang'] === 'en' ? null : $line['alt'],
                'qty' => $line['qty'],
                'uom' => $line['unit'],
                'price' => (float) $line['price'],
                'sum' => (float) $line['amount'],
            ]);
        }
        $this->addNodes($root, [
            'net' => (float) $d['subtotal'],
            'vat_10' => (float) $d['vat'],
            'gross' => (float) $d['total'],
        ]);
    }

    private function addAttributesXml(DOMDocument $dom, array $d, ?string $tax): void
    {
        $p = $d['party'];
        $c = $d['company'];
        $root = $this->addNode($dom, 'Document', null, [
            'type' => 'INV',
            'id' => $d['number'],
            'date' => str_replace('-', '', $d['date']),
            'due' => str_replace('-', '', $d['due']),
            'cur' => 'VCR',
        ]);
        $supplier = ['role' => 'S', 'name' => $p['name'], 'alt' => $p['latin'], 'tax' => $tax];
        $this->addNode($root, 'Party', null, array_filter($supplier));
        $this->addNode($root, 'Party', null, ['role' => 'C', 'name' => $c['name'], 'tax' => $c['tax']]);
        $references = [
            'po' => $d['order_number'],
            'dn' => $d['notes'][0]['number'] ?? null,
            'from' => $d['service'][0] ?? null,
            'to' => $d['service'][1] ?? null,
        ];
        $this->addNode($root, 'Ref', null, array_filter($references));
        foreach ($d['lines'] as $line) {
            $this->addNode($root, 'L', null, [
                'item' => $line['description'],
                'q' => $line['qty'],
                'u' => $line['unit'],
                'p' => (float) $line['price'],
                'a' => (float) $line['amount'],
            ]);
        }
        $this->addNode($root, 'Sum', null, [
            'net' => (float) $d['subtotal'],
            'vat' => (float) $d['vat'],
            'total' => (float) $d['total'],
        ]);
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

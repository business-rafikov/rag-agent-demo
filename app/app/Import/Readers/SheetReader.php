<?php

declare(strict_types=1);

namespace App\Import\Readers;

use App\Import\Content;
use App\Support\Text;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use RuntimeException;

/** Excel and CSV files. */
final class SheetReader implements FormatReader
{
    public function read(string $file): Content
    {
        $reader = IOFactory::createReaderForFile($file, [IOFactory::READER_XLSX, IOFactory::READER_CSV]);
        $reader->setReadDataOnly(false);
        if ($reader instanceof Xlsx) {
            SafeZip::open($file);
        }
        $book = $reader->load($file);
        $content = new Content();
        foreach ($book->getAllSheets() as $sheet) {
            if ($sheet->getHighestDataRow() > config('demo.import.max_table_rows')) {
                throw new RuntimeException('The table has too many rows');
            }
            // Formulas are not calculated; the value saved in the file is used.
            $rows = array_values(array_filter(array_map($this->convertRow(...), $sheet->toArray('', false, true, false))));
            $rows && $content->addTextPage(implode("\n", array_map(fn($r) => implode(' | ', $r), $rows)), $rows);
        }

        return $content;
    }

    /** @return list<string> the cells of one row without empty ones at the end */
    private function convertRow(array $row): array
    {
        $row = array_map($this->convertValue(...), $row);
        while ($row && end($row) === '') {
            array_pop($row);
        }

        return $row;
    }

    /** Spreadsheet programs can store 853.71 as 853.71000000000004. */
    private function convertValue(mixed $value): string
    {
        return preg_match('/^-?\d+\.\d{9,}$/', (string) $value)
            ? (string) json_encode(round((float) $value, 8))
            : trim(Text::clean((string) $value));
    }
}

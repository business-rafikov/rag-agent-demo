<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\ExportStatus;
use App\Enums\FindingStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

/** Writes the findings of one user to an Excel file. */
class ExportFindings implements ShouldQueue
{
    use Queueable;

    /** Headings with the width of their columns */
    private const array COLUMNS = [
        'No.' => 6,
        'Possible violation' => 40,
        'Type' => 12,
        'Explanation' => 60,
        'Law or rule' => 24,
        'Amount ({currency})' => 14,
        'Status' => 12,
        'Comment' => 30,
        'Evidence' => 60,
        'Created (UTC)' => 19,
    ];

    /** Row with the headings */
    private const int HEAD = 3;

    public function __construct(private int $export) {}

    public static function getFolder(): string
    {
        return config('storage.state') . '/exports';
    }

    public function handle(): void
    {
        $export = DB::table('exports')->where('id', $this->export)->first();
        if (!$export) {
            return;
        }
        File::ensureDirectoryExists(self::getFolder());
        $name = $this->export . '-' . Str::random(16) . '.xlsx';
        new Xlsx($this->createBook($this->getRows($export->user_id)))->save(self::getFolder() . '/' . $name);
        DB::table('exports')
            ->where('id', $this->export)
            ->update(['status' => ExportStatus::Ready, 'file' => $name, 'updated_at' => now()]);
        $this->deleteOld();
    }

    /** @return list<list<string|int|float|null>> one row per finding, in the order of COLUMNS */
    private function getRows(int $user): array
    {
        $findings = DB::table('findings')->where('user_id', $user)->orderBy('id')->get();
        $evidence = DB::table('finding_evidence')
            ->whereIn('finding_id', $findings->pluck('id'))
            ->orderBy('id')
            ->get()
            ->groupBy('finding_id');

        return $findings
            ->map(
                fn($f) => [
                    $f->id,
                    $f->title,
                    $f->type,
                    $f->explanation,
                    $f->law,
                    $f->amount === null ? null : (float) $f->amount,
                    FindingStatus::from($f->status)->getLabel(),
                    $f->comment,
                    ($evidence[$f->id] ?? collect())->map($this->describeSource(...))->implode("\n"),
                    $f->created_at,
                ],
            )
            ->all();
    }

    private function describeSource(object $evidence): string
    {
        return $evidence->record_table
            ? "Record {$evidence->record_table} {$evidence->record_id}"
            : "{$evidence->document_path}: “{$evidence->quote}”";
    }

    private function createBook(array $rows): Spreadsheet
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle('Findings');
        $sheet->setCellValue(
            'A1',
            'Findings of the audit. Synthetic data: the company, the people and all documents are invented.',
        );
        $headings = array_map(
            fn($heading) => strtr($heading, ['{currency}' => config('company.currency')]),
            array_keys(self::COLUMNS),
        );
        foreach ([$headings, ...$rows] as $y => $row) {
            foreach ($row as $x => $value) {
                $this->write($sheet->getCell([$x + 1, $y + self::HEAD]), $value);
            }
        }
        foreach (array_values(self::COLUMNS) as $x => $width) {
            $sheet->getColumnDimensionByColumn($x + 1)->setWidth($width);
        }
        $table = 'A' . self::HEAD . ':' . $sheet->getHighestColumn() . (self::HEAD + count($rows));
        $sheet->getStyle($table)->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getStyle(self::HEAD . ':' . self::HEAD)->getFont()->setBold(true);
        $sheet->getStyle('F')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
        $sheet->freezePane('A' . (self::HEAD + 1));
        $sheet->setAutoFilter($table);

        return $book;
    }

    /** Text is stored as text, so that a cell beginning with "=" is never a formula. */
    private function write(Cell $cell, string|int|float|null $value): void
    {
        $cell->setValueExplicit(
            $value,
            match (true) {
                $value === null => DataType::TYPE_NULL,
                is_string($value) => DataType::TYPE_STRING,
                default => DataType::TYPE_NUMERIC,
            },
        );
    }

    private function deleteOld(): void
    {
        $limit = now()->subHours(config('interface.export_hours'));
        foreach (File::glob(self::getFolder() . '/*.xlsx') as $file) {
            File::lastModified($file) < $limit->getTimestamp() && File::delete($file);
        }
        DB::table('exports')->where('created_at', '<', $limit)->delete();
    }

    public function failed(?Throwable $e): void
    {
        DB::table('exports')
            ->where('id', $this->export)
            ->update(['status' => ExportStatus::Failed, 'updated_at' => now()]);
    }
}

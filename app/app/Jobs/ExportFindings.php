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
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

/** Writes the findings of one user to an Excel file. */
class ExportFindings implements ShouldQueue
{
    use Queueable;

    public function __construct(private int $export) {}

    public static function folder(): string
    {
        return config('demo.state') . '/exports';
    }

    public function handle(): void
    {
        $export = DB::table('exports')->where('id', $this->export)->first();
        if (!$export) {
            return;
        }
        $rows = [
            [
                'No.',
                'Possible violation',
                'Type',
                'Explanation',
                'Law or rule',
                'Amount (' . config('company.currency') . ')',
                'Status',
                'Comment',
                'Evidence',
                'Created (UTC)',
            ],
        ];
        foreach (DB::table('findings')->where('user_id', $export->user_id)->orderBy('id')->cursor() as $f) {
            $evidence = DB::table('finding_evidence')
                ->where('finding_id', $f->id)
                ->orderBy('id')
                ->get()
                ->map(
                    fn($e) => $e->record_table
                        ? "Record {$e->record_table} {$e->record_id}"
                        : "{$e->document_path}: “{$e->quote}”",
                )
                ->implode("\n");
            $rows[] = [
                $f->id,
                $f->title,
                $f->type,
                $f->explanation,
                $f->law,
                $f->amount === null ? null : (float) $f->amount,
                FindingStatus::from($f->status)->label(),
                $f->comment,
                $evidence,
                $f->created_at,
            ];
        }
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle('Findings');
        $sheet->setCellValue(
            'A1',
            'Findings of the audit. Synthetic data: the company, the people and all documents are invented.',
        );
        foreach ($rows as $y => $row) {
            foreach ($row as $x => $value) {
                // Text is stored as text, so that a cell beginning with "=" is never a formula.
                $sheet->getCell([$x + 1, $y + 3])->setValueExplicit(
                    $value,
                    match (true) {
                        $value === null => DataType::TYPE_NULL,
                        is_int($value), is_float($value) => DataType::TYPE_NUMERIC,
                        default => DataType::TYPE_STRING,
                    },
                );
            }
        }
        $last = count($rows) + 2;
        $sheet->getStyle('A3:J3')->getFont()->setBold(true);
        $sheet
            ->getStyle("A3:J$last")
            ->getAlignment()
            ->setWrapText(true)
            ->setVertical('top');
        $sheet
            ->getStyle("F4:F$last")
            ->getNumberFormat()
            ->setFormatCode('#,##0.00');
        foreach (
            [
                'A' => 6,
                'B' => 40,
                'C' => 12,
                'D' => 60,
                'E' => 24,
                'F' => 14,
                'G' => 12,
                'H' => 30,
                'I' => 60,
                'J' => 19,
            ] as $column => $width
        ) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->freezePane('A4');
        $sheet->setAutoFilter("A3:J$last");

        File::ensureDirectoryExists(self::folder());
        $name = $this->export . '-' . Str::random(16) . '.xlsx';
        new Xlsx($book)->save(self::folder() . '/' . $name);
        DB::table('exports')
            ->where('id', $this->export)
            ->update(['status' => ExportStatus::Ready, 'file' => $name, 'updated_at' => now()]);
        foreach (File::glob(self::folder() . '/*.xlsx') as $old) {
            File::lastModified($old) < now()->subHours(config('demo.export_hours'))->getTimestamp()
                && File::delete($old);
        }
    }

    public function failed(?Throwable $e): void
    {
        DB::table('exports')
            ->where('id', $this->export)
            ->update(['status' => ExportStatus::Failed, 'updated_at' => now()]);
    }
}

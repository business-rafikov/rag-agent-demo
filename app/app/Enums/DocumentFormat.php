<?php

declare(strict_types=1);

namespace App\Enums;

/** File formats that the import can read, by file extension. Each needs its own method in App\Import\Reader. */
enum DocumentFormat: string
{
    use HasValues;

    case Pdf = 'pdf';
    case Word = 'docx';
    case Excel = 'xlsx';
    case Csv = 'csv';
    case Email = 'eml';
    case Xml = 'xml';

    public static function findByFile(string $path): ?self
    {
        return self::tryFrom(strtolower(pathinfo($path, PATHINFO_EXTENSION)));
    }

    public function getMime(): string
    {
        return match ($this) {
            self::Pdf => 'application/pdf',
            self::Word => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            self::Excel => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            self::Csv => 'text/csv',
            self::Email => 'message/rfc822',
            self::Xml => 'application/xml',
        };
    }
}

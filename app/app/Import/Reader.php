<?php

declare(strict_types=1);

namespace App\Import;

use App\Enums\DocumentFormat;
use App\Import\Readers\EmailReader;
use App\Import\Readers\PdfReader;
use App\Import\Readers\SheetReader;
use App\Import\Readers\WordReader;
use App\Import\Readers\XmlReader;
use RuntimeException;

/** Extracts text from every supported format. */
final class Reader
{
    public function read(string $file): Content
    {
        if (filesize($file) > config('demo.import.max_file_bytes')) {
            throw new RuntimeException('The file is too large');
        }
        $reader = match (DocumentFormat::findByFile($file)) {
            DocumentFormat::Pdf => new PdfReader(),
            DocumentFormat::Word => new WordReader(),
            DocumentFormat::Excel, DocumentFormat::Csv => new SheetReader(),
            DocumentFormat::Email => new EmailReader(),
            DocumentFormat::Xml => new XmlReader(),
            null => throw new RuntimeException('This file format is not supported'),
        };

        return $reader->read($file);
    }
}

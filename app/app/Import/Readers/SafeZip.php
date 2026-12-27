<?php

declare(strict_types=1);

namespace App\Import\Readers;

use RuntimeException;
use ZipArchive;

/** Opens packed files that cannot be trusted. */
final class SafeZip
{
    public static function open(string $file): ZipArchive
    {
        $zip = new ZipArchive();
        if ($zip->open($file, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('The file cannot be opened');
        }
        $size = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $size += $zip->statIndex($i)['size'] ?? throw new RuntimeException('The file is damaged');
        }
        if ($size > config('demo.import.max_unpacked_bytes')) {
            throw new RuntimeException('The unpacked file is too large');
        }

        return $zip;
    }

    public static function readEntry(string $file, string $entry): string
    {
        $content = self::open($file)->getFromName($entry);

        return $content !== false ? $content : throw new RuntimeException('The file is damaged');
    }
}

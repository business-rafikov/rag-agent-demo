<?php

declare(strict_types=1);

namespace App\Import\Readers;

use App\Import\Content;

/** Extracts the text of files in one format. */
interface FormatReader
{
    public function read(string $file): Content;
}

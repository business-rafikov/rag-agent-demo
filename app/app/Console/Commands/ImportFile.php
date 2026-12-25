<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Import\Importer;
use Illuminate\Console\Command;

class ImportFile extends Command
{
    protected $signature = 'demo:import-file {path}';

    protected $description = 'Imports one file. Used by demo:import, which starts one process per file';

    protected $hidden = true;

    public function handle(Importer $importer): int
    {
        return $importer->import($this->argument('path')) ? self::SUCCESS : self::FAILURE;
    }
}

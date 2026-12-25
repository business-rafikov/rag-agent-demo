<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Company\AgentViews;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

class Prepare extends Command
{
    protected $signature = 'demo:prepare';

    protected $description = 'Loads the company records from the dataset and creates the views for the agent';

    public function handle(): int
    {
        $file = config('demo.import.dataset') . '/database/company.sql';
        $hash = hash_file('sha256', $file);
        if (DB::table('docs.import_state')->where('name', 'company_records')->value('value') !== $hash) {
            $this->info('Loading the company records');
            $config = config('database.connections.company');
            // The password goes through the environment, so it is not visible in the list of processes.
            $process = new Process(
                [
                    'mariadb',
                    '--ssl=0',
                    '-h',
                    $config['host'],
                    '-P',
                    (string) $config['port'],
                    '-u',
                    $config['username'],
                    'company',
                ],
                env: ['MYSQL_PWD' => $config['password']],
                timeout: config('demo.dump_seconds'),
            );
            $process->setInput(fopen($file, 'r'));
            $process->mustRun();
            DB::table('docs.import_state')->updateOrInsert(['name' => 'company_records'], ['value' => $hash]);
        }
        AgentViews::create();

        return self::SUCCESS;
    }
}

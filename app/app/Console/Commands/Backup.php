<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class Backup extends Command
{
    protected $signature = 'demo:backup {--restore : read a backup from standard input and replace the present data}';

    protected $description = 'Writes users, conversations, findings and spending to standard output';

    public function handle(): int
    {
        $config = config('database.connections.app');
        $connect = ['--ssl=0', '-h', $config['host'], '-P', (string) $config['port'], '-u', $config['username']];
        $isRestore = $this->option('restore');
        $process = new Process(
            $isRestore
                // Without the sandbox a manipulated file could start programs.
                ? ['mariadb', '--sandbox', ...$connect, 'app']
                : [
                    'mariadb-dump',
                    ...$connect,
                    '--single-transaction',
                    '--skip-lock-tables',
                    '--no-create-info',
                    '--replace',
                    '--complete-insert',
                    '--skip-triggers',
                    'app',
                    ...config('storage.backup_tables'),
                ],
            env: ['MYSQL_PWD' => $config['password']],
            timeout: config('storage.dump_seconds'),
        );
        if ($isRestore) {
            $input = stream_get_contents(STDIN);
            if (!str_contains($input, 'REPLACE') || !str_contains($input, '-- Dump completed')) {
                $this->error('This is not a complete backup. Nothing was changed.');

                return self::FAILURE;
            }
            $empty = implode(
                '',
                array_map(fn($t) => "DELETE FROM `$t`;\n", array_reverse(config('storage.backup_tables'))),
            );
            $process->setInput("SET FOREIGN_KEY_CHECKS=0;\nSTART TRANSACTION;\n$empty$input\nCOMMIT;\n");
        }
        $process->run(function (string $type, string $data): void {
            fwrite($type === Process::ERR ? STDERR : STDOUT, $data);
        });
        $isRestore && $process->isSuccessful() && $this->info('The backup was restored.');

        return $process->getExitCode() ?? self::FAILURE;
    }
}

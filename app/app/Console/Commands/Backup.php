<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class Backup extends Command
{
    /** Everything that exists only in this installation. The rest can be rebuilt from the repository. */
    private const TABLES = ['users', 'conversations', 'messages', 'citations', 'agent_runs', 'agent_steps', 'budget_periods', 'budget_reservations', 'usage_counters', 'findings', 'finding_evidence'];

    protected $signature = 'demo:backup {--restore : read a backup from standard input and replace the present data}';

    protected $description = 'Writes users, conversations, findings and spending to standard output';

    public function handle(): int
    {
        $config = config('database.connections.app');
        $connect = ['--ssl=0', '-h', $config['host'], '-P', (string) $config['port'], '-u', $config['username']];
        $restore = $this->option('restore');
        $process = new Process($restore ? ['mariadb', ...$connect, 'app'] : ['mariadb-dump', ...$connect, '--single-transaction', '--skip-lock-tables', '--no-create-info', '--replace', '--complete-insert', '--skip-triggers', 'app', ...self::TABLES],
            env: ['MYSQL_PWD' => $config['password']], timeout: 600);
        if ($restore) {
            $input = stream_get_contents(STDIN);
            if (! str_contains($input, 'REPLACE') || ! str_contains($input, '-- Dump completed')) {
                $this->error('This is not a complete backup. Nothing was changed.');

                return self::FAILURE;
            }
            $empty = implode('', array_map(fn ($t) => "DELETE FROM `$t`;\n", array_reverse(self::TABLES)));
            $process->setInput("SET FOREIGN_KEY_CHECKS=0;\nSTART TRANSACTION;\n$empty$input\nCOMMIT;\n");
        }
        $process->run(fn ($type, $data) => fwrite($type === Process::ERR ? STDERR : STDOUT, $data));
        $restore && $process->isSuccessful() && $this->info('The backup was restored.');

        return $process->getExitCode();
    }
}

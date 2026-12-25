<?php

declare(strict_types=1);

namespace Generator;

use RuntimeException;

/** Prints HTML pages to PDF or PNG, several at a time. */
final class Chromium
{
    /** @param list<array{html: string, out: string, mode: 'pdf'|'png'}> $jobs */
    public static function run(array $jobs, string $work, int $parallel): void
    {
        $binary = getenv('CHROMIUM') ?: '/usr/bin/chromium';
        $running = [];
        $n = 0;
        while ($jobs || $running) {
            while ($jobs && count($running) < $parallel) {
                $job = array_shift($jobs);
                $id = $n++;
                file_put_contents("$work/$id.html", $job['html']);
                $output =
                    $job['mode'] === 'pdf'
                        ? ['--no-pdf-header-footer', '--disable-pdf-tagging', "--print-to-pdf={$job['out']}"]
                        : [
                            '--window-size=794,1123',
                            '--force-device-scale-factor=1.6',
                            '--hide-scrollbars',
                            "--screenshot={$job['out']}",
                        ];
                $command = [
                    $binary,
                    '--headless',
                    '--no-sandbox',
                    '--disable-gpu',
                    '--disable-dev-shm-usage',
                    '--disable-background-networking',
                    "--user-data-dir=$work/profile-$id",
                    ...$output,
                    "file://$work/$id.html",
                ];
                $process = proc_open(
                    $command,
                    [1 => ['file', '/dev/null', 'w'], 2 => ['file', "$work/$id.log", 'w']],
                    $pipes,
                );
                $running[$id] = [$process, $job['out'], microtime(true)];
            }
            foreach ($running as $id => [$process, $out, $start]) {
                $status = proc_get_status($process);
                if ($status['running'] && microtime(true) - $start < 60) {
                    continue;
                }
                if ($status['running']) {
                    proc_terminate($process, 9);
                }
                proc_close($process);
                unset($running[$id]);
                if (!is_file($out) || filesize($out) === 0) {
                    throw new RuntimeException("Chromium created no $out: " . file_get_contents("$work/$id.log"));
                }
                exec('rm -rf ' . escapeshellarg("$work/profile-$id") . ' ' . escapeshellarg("$work/$id.html"));
            }
            usleep(20000);
        }
    }
}

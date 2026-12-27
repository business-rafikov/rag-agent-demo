<?php

declare(strict_types=1);

namespace Generator;

use RuntimeException;

/** Turns HTML pages into PDF files and images. For PDF files one browser is controlled through its DevTools protocol on two pipes. */
final class Chromium
{
    /** Longest time for one answer of the browser */
    private const SECONDS = 60;

    private int $sent = 0;

    private string $received = '';

    private ?string $session = null;

    /**
     * @param  resource  $process
     * @param  resource  $input
     * @param  resource  $output
     */
    private function __construct(private $process, private $input, private $output) {}

    /** @param array<string, string> $pages HTML by path of the PDF file */
    public static function savePdf(array $pages, string $work): void
    {
        $browser = self::start("$work/profile");
        foreach ($pages as $path => $html) {
            file_put_contents("$work/page.html", $html);
            $browser->call('Page.navigate', ['url' => "file://$work/page.html"]);
            $browser->wait(fn($message) => ($message['method'] ?? null) === 'Page.loadEventFired');
            $result = $browser->call('Page.printToPDF', [
                'printBackground' => true,
                'preferCSSPageSize' => true,
                'generateTaggedPDF' => false,
            ]);
            file_put_contents($path, base64_decode($result['data'], true));
        }
        proc_terminate($browser->process);
        proc_close($browser->process);
    }

    /** An image of the page for a scan. */
    public static function savePng(string $html, string $path, string $work): void
    {
        file_put_contents("$work/page.html", $html);
        $command = [
            ...self::getCommand("$work/profile"),
            '--window-size=794,1123',
            '--force-device-scale-factor=1.6',
            '--hide-scrollbars',
            "--screenshot=$path",
            "file://$work/page.html",
        ];
        exec(implode(' ', array_map(escapeshellarg(...), $command)) . ' 2>&1', $output);
        if (!is_file($path) || filesize($path) === 0) {
            throw new RuntimeException("Chromium created no $path: " . implode("\n", $output));
        }
    }

    /** @return list<string> */
    private static function getCommand(string $profile): array
    {
        return [
            getenv('CHROMIUM') ?: '/usr/bin/chromium',
            '--headless',
            '--no-sandbox',
            '--disable-gpu',
            '--disable-dev-shm-usage',
            '--disable-background-networking',
            "--user-data-dir=$profile",
        ];
    }

    private static function start(string $profile): self
    {
        $command = [...self::getCommand($profile), '--remote-debugging-pipe'];
        $process = proc_open(
            $command,
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', "$profile.log", 'w'], 3 => ['pipe', 'r'], 4 => ['pipe', 'w']],
            $pipes,
        );
        $browser = new self($process, $pipes[3], $pipes[4]);
        $target = $browser->call('Target.createTarget', ['url' => 'about:blank']);
        $attached = $browser->call('Target.attachToTarget', ['targetId' => $target['targetId'], 'flatten' => true]);
        $browser->session = $attached['sessionId'];
        $browser->call('Page.enable');

        return $browser;
    }

    /** Sends a command and returns its result. */
    private function call(string $method, array $params = []): array
    {
        $id = ++$this->sent;
        $message = ['id' => $id, 'method' => $method, 'params' => (object) $params];
        fwrite(
            $this->input,
            json_encode($message + ($this->session === null ? [] : ['sessionId' => $this->session])) . "\0",
        );
        $answer = $this->wait(fn($message) => ($message['id'] ?? null) === $id);

        return $answer['result'] ?? throw new RuntimeException("Chromium, $method: " . json_encode($answer['error']));
    }

    /** Reads messages until one fits. They end with a zero byte. */
    private function wait(callable $fits): array
    {
        $end = microtime(true) + self::SECONDS;
        while (microtime(true) < $end) {
            while (($length = strpos($this->received, "\0")) !== false) {
                $message = json_decode(substr($this->received, 0, $length), true, 512, JSON_THROW_ON_ERROR);
                $this->received = substr($this->received, $length + 1);
                if ($fits($message)) {
                    return $message;
                }
            }
            $read = [$this->output];
            $none = null;
            if (stream_select($read, $none, $none, 1)) {
                $this->received .= fread($this->output, 1 << 16);
            }
        }
        throw new RuntimeException('Chromium does not answer');
    }
}

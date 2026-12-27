<?php

declare(strict_types=1);

namespace App\Search;

use Illuminate\Support\Facades\File;

/**
 * Embeddings kept in the repository, so that a new installation need not compute them again.
 * File format: compressed records of 32 bytes hash and 1024 numbers of 4 bytes. A small text file names the model.
 */
final class SavedEmbeddings
{
    /** @return array<string, string> hash => vector */
    public function load(): array
    {
        if ($this->getModel() !== config('demo.embeddings.model')) {
            return [];
        }
        $size = 32 + 4 * config('demo.embeddings.dimensions');
        $result = [];
        foreach (File::glob($this->getDirectory() . '/part-*.gz') as $file) {
            foreach (str_split((string) gzdecode(File::get($file)), $size) as $record) {
                if (strlen($record) === $size) {
                    $result[bin2hex(substr($record, 0, 32))] = substr($record, 32);
                }
            }
        }

        return $result;
    }

    /** @param iterable<string, string> $vectors hash => vector */
    public function save(iterable $vectors): int
    {
        File::ensureDirectoryExists($this->getDirectory(), 0777);
        File::delete(File::glob($this->getDirectory() . '/part-*.gz'));
        $part = 1;
        $count = 0;
        $buffer = '';
        $write = function () use (&$part, &$buffer): void {
            File::put(sprintf('%s/part-%03d.gz', $this->getDirectory(), $part++), gzencode($buffer, 9));
            $buffer = '';
        };
        foreach ($vectors as $hash => $vector) {
            $buffer .= hex2bin($hash) . $vector;
            $count++;
            strlen($buffer) >= config('demo.embeddings.part_bytes') && $write();
        }
        $buffer !== '' && $write();
        File::put($this->getDirectory() . '/model.txt', config('demo.embeddings.model') . "\n");

        return $count;
    }

    public function getModel(): ?string
    {
        $file = $this->getDirectory() . '/model.txt';

        return File::isFile($file) ? trim(File::get($file)) : null;
    }

    private function getDirectory(): string
    {
        return config('demo.embeddings.path');
    }
}

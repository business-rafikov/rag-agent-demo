<?php

namespace App\Search;

/**
 * Embeddings kept in the repository, so that a new installation need not compute them again.
 * File format: compressed records of 32 bytes hash and 1024 numbers of 4 bytes. A small text file names the model.
 */
final class SavedEmbeddings
{
    private const PART_BYTES = 40 * 1024 * 1024;

    /** @return array<string, string> hash => vector */
    public function load(): array
    {
        if ($this->model() !== config('demo.embeddings.model')) {
            return [];
        }
        $size = 32 + 4 * config('demo.embeddings.dimensions');
        $result = [];
        foreach (glob($this->directory().'/part-*.gz') as $file) {
            foreach (str_split((string) gzdecode(file_get_contents($file)), $size) as $record) {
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
        is_dir($this->directory()) || mkdir($this->directory(), 0777, true);
        array_map(unlink(...), glob($this->directory().'/part-*.gz'));
        $part = 1;
        $count = 0;
        $buffer = '';
        $write = function () use (&$part, &$buffer) {
            file_put_contents(sprintf('%s/part-%03d.gz', $this->directory(), $part++), gzencode($buffer, 9));
            $buffer = '';
        };
        foreach ($vectors as $hash => $vector) {
            $buffer .= hex2bin($hash).$vector;
            $count++;
            strlen($buffer) >= self::PART_BYTES && $write();
        }
        $buffer !== '' && $write();
        file_put_contents($this->directory().'/model.txt', config('demo.embeddings.model')."\n");

        return $count;
    }

    public function model(): ?string
    {
        $file = $this->directory().'/model.txt';

        return is_file($file) ? trim(file_get_contents($file)) : null;
    }

    private function directory(): string
    {
        return config('demo.embeddings.path');
    }
}

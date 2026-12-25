<?php

declare(strict_types=1);

namespace App\Search;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/** Gets embeddings from the local model. */
class Embedder
{
    /**
     * @param  list<string>  $texts
     * @return list<string> one packed vector (32-bit numbers) per text
     */
    public function embed(array $texts, int $timeout): array
    {
        $response = Http::timeout($timeout)
            ->connectTimeout(config('demo.embeddings.connect_seconds'))
            ->post(config('demo.embeddings.url') . '/api/embed', [
                'model' => config('demo.embeddings.model'),
                'input' => $texts,
                'truncate' => true,
            ])
            ->throw()
            ->json('embeddings');
        if (!is_array($response) || count($response) !== count($texts)) {
            throw new RuntimeException('The embedding model gave an unexpected reply');
        }

        return array_map(function (array $vector) {
            if (count($vector) !== config('demo.embeddings.dimensions')) {
                throw new RuntimeException('The embedding model has a different number of dimensions');
            }

            return pack('g*', ...$vector);
        }, $response);
    }

    public function isReady(): bool
    {
        try {
            $names =
                Http::timeout(config('demo.embeddings.ready_seconds'))
                    ->connectTimeout(config('demo.embeddings.connect_seconds'))
                    ->get(config('demo.embeddings.url') . '/api/tags')
                    ->json('models.*.name') ?? [];

            return (bool) array_filter(
                $names,
                fn($name) => str_starts_with($name, config('demo.embeddings.model') . ':'),
            );
        } catch (Throwable) {
            return false;
        }
    }
}

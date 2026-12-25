<?php

declare(strict_types=1);

/** Shared by the checks in this folder. They run in their own container, never in the app: see README.md. */
function db(): PDO
{
    static $db = null;

    return $db ??= new PDO(
        'mysql:host=' . (getenv('DB_HOST') ?: 'db') . ';dbname=docs;charset=utf8mb4',
        'worker',
        getenv('DB_WORKER_PASSWORD') ?: 'worker-local-only',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ],
    );
}

function rows(string $sql, array $values = []): array
{
    $statement = db()->prepare($sql);
    $statement->execute($values);

    return $statement->fetchAll();
}

function expected(): array
{
    return json_decode(file_get_contents(__DIR__ . '/../documents.json'), true);
}

/** @param list<list<string|int|float>> $rows */
function table(array $head, array $rows): void
{
    echo '| ' . implode(' | ', $head) . " |\n|" . str_repeat('---|', count($head)) . "\n";
    foreach ($rows as $row) {
        echo '| ' . implode(' | ', $row) . " |\n";
    }
}

<?php

declare(strict_types=1);

$connection = fn(string $database, string $user, ?string $password) => [
    'driver' => 'mariadb',
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '3306'),
    'database' => $database,
    'username' => $user,
    'password' => $password,
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_uca1400_ai_ci',
    'prefix' => '',
    'strict' => true,
    'engine' => null,
];

return [
    'default' => 'app',

    'connections' => [
        // Rights depend on the account: "app" in the web application, "worker" in the background.
        'app' => $connection('app', env('DB_USERNAME', 'app'), env('DB_PASSWORD')),
        'company' => $connection('company', env('DB_USERNAME', 'app'), env('DB_PASSWORD')),
        // Read-only account for SQL written by the AI model.
        'agent' => $connection('agent', env('DB_AGENT_USERNAME', 'agent'), env('DB_AGENT_PASSWORD')),
    ],

    'migrations' => ['table' => 'migrations', 'update_date_on_publish' => false],
];

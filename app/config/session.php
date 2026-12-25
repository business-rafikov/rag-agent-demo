<?php

declare(strict_types=1);

use Illuminate\Support\Str;

return [
    'driver' => 'database',
    'connection' => null,
    'table' => 'sessions',
    // Minutes without a request after which a user must log in again
    'lifetime' => (int) env('SESSION_LIFETIME', 120),
    'expire_on_close' => false,
    // The session holds only the number of the user and the token against forged requests.
    'encrypt' => false,
    'serialization' => 'json',
    // Old sessions are deleted at 2 of 100 requests.
    'lottery' => [2, 100],
    'cookie' => Str::slug((string) env('APP_NAME', 'rag-agent-demo')) . '-session',
    'path' => '/',
    'domain' => null,
    // true if the app is served over https
    'secure' => (bool) env('SESSION_SECURE_COOKIE', false),
    'http_only' => true,
    'same_site' => 'strict',
    'partitioned' => false,
];

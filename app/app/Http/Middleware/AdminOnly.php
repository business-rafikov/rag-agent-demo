<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminOnly
{
    public function handle(Request $request, Closure $next): mixed
    {
        abort_unless((bool) $request->user()?->is_admin, 403, 'Only for administrators.');

        return $next($request);
    }
}

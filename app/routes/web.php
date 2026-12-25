<?php

declare(strict_types=1);

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\FindingController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

// There is no route for imports, embeddings or tests: they run only from the command line.
Route::prefix('api')->group(function (): void {
    Route::get('state', [SessionController::class, 'state'])->middleware('throttle:' . config('demo.limits.state_minute') . ',1,state');
    Route::post('login', [SessionController::class, 'login'])->middleware('throttle:' . config('demo.limits.login_minute') . ',1,login');

    Route::middleware(['auth', 'throttle:' . config('demo.limits.requests_minute') . ',1,all'])->group(function (): void {
        Route::post('logout', [SessionController::class, 'logout']);
        Route::get('options', [SessionController::class, 'options']);

        Route::get('conversations', [ChatController::class, 'index']);
        Route::get('conversations/{id}', [ChatController::class, 'show'])->whereNumber('id');
        Route::delete('conversations/{id}', [ChatController::class, 'destroy'])->whereNumber('id');
        Route::post('ask', [ChatController::class, 'ask']);
        Route::post('saved/{position}', [ChatController::class, 'saved'])->whereNumber('position');

        Route::get('documents', [DocumentController::class, 'index']);
        Route::get('documents/{id}', [DocumentController::class, 'show'])->whereNumber('id');
        Route::get('documents/{id}/file', [DocumentController::class, 'file'])->whereNumber('id');
        Route::get('citations/{id}', [DocumentController::class, 'citation'])->whereNumber('id');
        Route::get('evidence/{id}', [DocumentController::class, 'evidence'])->whereNumber('id');

        Route::get('findings', [FindingController::class, 'index']);
        Route::patch('findings/{id}', [FindingController::class, 'update'])->whereNumber('id');
        Route::post('exports', [FindingController::class, 'export'])->middleware('throttle:' . config('demo.limits.exports_minute') . ',1,export');
        Route::get('exports/{id}', [FindingController::class, 'exportState'])->whereNumber('id');
        Route::get('exports/{id}/file', [FindingController::class, 'exportFile'])->whereNumber('id');

        Route::middleware('admin')
            ->prefix('admin')
            ->group(function (): void {
                Route::get('overview', [AdminController::class, 'overview']);
                Route::get('runs', [AdminController::class, 'runs']);
                Route::get('runs/{id}', [AdminController::class, 'run'])->whereNumber('id');
            });
    });
});

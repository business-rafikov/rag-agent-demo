<?php

declare(strict_types=1);

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\FindingController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

// There is no route for imports, embeddings or tests: they run only from the command line.
// Longer numbers do not fit into an integer.
Route::pattern('id', '[0-9]{1,18}');
Route::pattern('position', '[0-9]{1,18}');

Route::prefix('api')->group(function (): void {
    Route::get('state', [SessionController::class, 'getState'])->middleware('throttle:' . config('demo.limits.state_minute') . ',1,state');
    Route::post('login', [SessionController::class, 'login'])->middleware('throttle:' . config('demo.limits.login_minute') . ',1,login');

    Route::middleware(['auth', 'throttle:' . config('demo.limits.requests_minute') . ',1,all'])->group(function (): void {
        Route::post('logout', [SessionController::class, 'logout']);
        Route::get('options', [SessionController::class, 'getOptions']);

        Route::get('conversations', [ChatController::class, 'index']);
        Route::get('conversations/{id}', [ChatController::class, 'show']);
        Route::delete('conversations/{id}', [ChatController::class, 'destroy']);
        Route::post('ask', [ChatController::class, 'ask']);
        Route::post('saved/{position}', [ChatController::class, 'openSaved']);

        Route::get('documents', [DocumentController::class, 'index']);
        Route::get('documents/{id}', [DocumentController::class, 'show']);
        Route::get('documents/{id}/file', [DocumentController::class, 'getFile']);
        Route::get('citations/{id}', [DocumentController::class, 'getCitation']);
        Route::get('evidence/{id}', [DocumentController::class, 'getEvidence']);

        Route::get('findings', [FindingController::class, 'index']);
        Route::patch('findings/{id}', [FindingController::class, 'update']);
        Route::post('exports', [FindingController::class, 'startExport'])->middleware('throttle:' . config('demo.limits.exports_minute') . ',1,export');
        Route::get('exports/{id}', [FindingController::class, 'getExportState']);
        Route::get('exports/{id}/file', [FindingController::class, 'getExportFile']);

        Route::middleware('admin')
            ->prefix('admin')
            ->group(function (): void {
                Route::get('overview', [AdminController::class, 'getOverview']);
                Route::get('runs', [AdminController::class, 'getRuns']);
                Route::get('runs/{id}', [AdminController::class, 'getRun']);
            });
    });
});

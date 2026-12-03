<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ConversationController;
use App\Http\Controllers\Api\V1\MessageController;
use App\Http\Controllers\Api\V1\TaskController;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (v1)
|--------------------------------------------------------------------------
|
| Contract: docs/API_CONTRACTS.md. Base path /api/v1, JSON only.
| Authentication is Sanctum stateful-SPA cookie/session auth:
| the client boots the CSRF cookie at /sanctum/csrf-cookie, then sends
| credentialed requests. The v1 group runs in the `web` middleware
| group so the session and CSRF middleware are available. There is no
| public registration route.
|
*/

Route::prefix('v1')->middleware(StartSession::class)->group(function () {
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);

        Route::apiResource('conversations', ConversationController::class)
            ->whereUuid('conversation');

        Route::post('conversations/{conversation}/messages', [MessageController::class, 'store'])
            ->whereUuid('conversation');

        Route::get('tasks/{task}', [TaskController::class, 'show'])
            ->whereUuid('task');
    });
});

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    /**
     * Read task status, summary and timestamps.
     *
     * Phase 1 exposes the durable status read endpoint only; progress
     * details, events and cancellation arrive in Phase 3.
     */
    public function show(Request $request, string $task): JsonResponse
    {
        $model = $request->user()
            ->tasks()
            ->whereKey($task)
            ->first();

        if ($model === null) {
            abort(404);
        }

        return ApiResponse::data($model->toSafeArray());
    }
}

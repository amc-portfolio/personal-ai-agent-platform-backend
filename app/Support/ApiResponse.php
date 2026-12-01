<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/**
 * Builds the documented response envelopes:
 *
 *   Success: { "data": ..., "meta": ... }        (meta omitted when unused)
 *   Error:   { "error": { "code", "message", "details?", "request_id" } }
 *
 * See docs/API_CONTRACTS.md.
 */
class ApiResponse
{
    /**
     * Paginated envelope with the documented meta shape.
     */
    public static function paginated(LengthAwarePaginator $paginator, ?array $transform = null): JsonResponse
    {
        $data = $paginator->getCollection()->map(
            fn ($item) => is_callable($transform) ? $transform($item) : $item->toSafeArray()
        )->values();

        return self::data($data, [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ]);
    }

    /**
     * Success envelope. Omit $meta when unused.
     *
     * @param  array<string, mixed>|mixed  $payload
     */
    public static function data(mixed $payload, ?array $meta = null, int $status = 200): JsonResponse
    {
        $body = ['data' => $payload];

        if ($meta !== null) {
            $body['meta'] = $meta;
        }

        return response()->json($body, $status);
    }

    /**
     * Error envelope. Never pass raw exception text or internals here;
     * the renderer in bootstrap/app.php decides what is safe to expose.
     *
     * @param  array<string, mixed>|null  $details
     */
    public static function error(string $code, string $message, int $status, ?array $details = null): JsonResponse
    {
        $error = [
            'code' => $code,
            'message' => $message,
            'request_id' => (string) Str::uuid(),
        ];

        if ($details !== null && $details !== []) {
            $error['details'] = $details;
        }

        return response()->json(['error' => $error], $status);
    }
}

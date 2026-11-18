<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;

/**
 * قالب یکسان همه‌ی پاسخ‌های JSON: { ok, message, data }
 */
final class ApiResponse
{
    public static function ok(mixed $data = null, string $message = '', int $status = 200): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    public static function fail(string $message, int $status = 400, mixed $data = null): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'message' => $message,
            'data' => $data,
        ], $status);
    }
}

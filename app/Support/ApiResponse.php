<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

final class ApiResponse
{
    /**
     * Generate a unique response ID.
     */
    private static function generateId(): string
    {
        return now()->format('YmdHisv') . '-' . Str::random(5);
    }

    /**
     * Standard API response.
     */
    public static function make(
        mixed $data = null,
        string $message = '',
        int $status = 200
    ): JsonResponse {
        return response()->json([
            'id' => self::generateId(),
            'data' => $data ?? (object) [],
            'status' => $status,
            'message' => $message,
        ], $status);
    }

    /**
     * Successful response.
     */
    public static function success(
        mixed $data = null,
        string $message = 'عملیات با موفقیت انجام شد.',
        int $status = 200
    ): JsonResponse {
        return self::make($data, $message, $status);
    }

    /**
     * Error response.
     */
    public static function error(
        string $message = 'خطایی رخ داده است.',
        int $status = 422,
        mixed $data = null
    ): JsonResponse {
        return self::make($data, $message, $status);
    }
}

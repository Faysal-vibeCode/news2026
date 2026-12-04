<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

/**
 * Standardized JSON response helpers matching API.md contracts.
 */
final class ApiResponse
{
    /**
     * Build a consistent JSON success payload.
     */
    public static function success(
        mixed $data = null,
        string $message = 'Operation completed.',
        int $status = 200,
        ?string $requestId = null
    ): JsonResponse {
        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        if ($requestId !== null) {
            $payload['request_id'] = $requestId;
        }

        return response()->json($payload, $status);
    }

    /**
     * Build a consistent JSON error payload without exposing sensitive internals.
     *
     * @param  array<string, mixed>  $errors
     */
    public static function error(
        string $message,
        int $status = 400,
        array $errors = [],
        ?string $requestId = null
    ): JsonResponse {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        if ($requestId !== null) {
            $payload['request_id'] = $requestId;
        }

        return response()->json($payload, $status);
    }
}

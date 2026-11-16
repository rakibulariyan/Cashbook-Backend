<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

abstract class BaseApiController extends Controller
{
    /**
     * Return a standardized success API response envelope.
     */
    protected function respondSuccess(mixed $data = null, ?string $message = null, int $status = 200, ?array $meta = null): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'error' => null,
            'meta' => $meta,
        ], $status);
    }

    /**
     * Return a standardized error API response envelope.
     */
    protected function respondError(string $message, string $code = 'BAD_REQUEST', ?array $errors = null, int $status = 400): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
            'error' => [
                'code' => $code,
                'message' => $message,
                'errors' => $errors,
            ],
            'meta' => null,
        ], $status);
    }
}

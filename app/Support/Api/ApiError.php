<?php

namespace App\Support\Api;

use Illuminate\Http\JsonResponse;

/** Erro padrão da API de parceiros: {"error": {"code", "message", "details"?}}. */
final class ApiError
{
    public static function response(string $code, string $message, int $status, ?array $details = null, array $headers = []): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];
        if ($details !== null) {
            $error['details'] = $details;
        }

        return response()->json(['error' => $error], $status, $headers);
    }
}

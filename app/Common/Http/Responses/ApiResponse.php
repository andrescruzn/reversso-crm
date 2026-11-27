<?php

declare(strict_types=1);

namespace App\Common\Http\Responses;

use App\Common\Enums\ErrorCode;
use Illuminate\Http\JsonResponse;

/**
 * Respuestas JSON de error para peticiones que esperan JSON (fetch con
 * X-Requested-With). La app no tiene API desde 2026-11-27, así que solo
 * quedan los errores que usa RoleMiddleware.
 *
 * Estructura: { "msg": "...", "errorCode": <int>, "data": null }
 */
final class ApiResponse
{
    public static function error(string $message, ErrorCode $code, int $statusCode): JsonResponse
    {
        return response()->json([
            'msg' => $message,
            'errorCode' => $code->value,
            'data' => null,
        ], $statusCode);
    }

    public static function unauthorized(string $message = 'No autorizado'): JsonResponse
    {
        return self::error($message, ErrorCode::UNAUTHORIZED, 401);
    }

    public static function forbidden(string $message = 'Acceso prohibido'): JsonResponse
    {
        return self::error($message, ErrorCode::FORBIDDEN, 403);
    }
}

<?php

declare(strict_types=1);

namespace App\Common\Enums;

/**
 * Códigos de error que el sistema realmente emite.
 *
 * CONVENCIÓN (para agregar nuevos):
 * - 1000-1099: errores generales
 * - 1200-1299: logística / viajes
 *
 * Solo se agrega un código cuando algo lo usa (los no usados se borraron
 * el 2026-11-27 junto con la API).
 */
enum ErrorCode: int
{
    // Generales
    case GENERAL_ERROR = 1000;
    case UNAUTHORIZED = 1003;
    case FORBIDDEN = 1004;

    // Viajes
    case TRACKING_NOT_STARTED = 1201;
    case TRACKING_INVALID_ODOMETER = 1204;
}

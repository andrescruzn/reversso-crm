<?php

declare(strict_types=1);

namespace App\Common\Support;

use Illuminate\Support\Carbon;

/**
 * Fechas que llegan por la URL (?from=...&to=...). Si el valor no es una
 * fecha válida Y-m-d se usa el valor por defecto, en vez de un error 500.
 */
final class DateInput
{
    public static function date(mixed $value, string $default): string
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            [$y, $m, $d] = array_map('intval', explode('-', $value));

            if (checkdate($m, $d, $y)) {
                return $value;
            }
        }

        return $default;
    }

    public static function startOfDay(mixed $value, \DateTimeInterface $default): Carbon
    {
        return Carbon::parse(self::date($value, $default->format("Y-m-d")))->startOfDay();
    }

    public static function endOfDay(mixed $value, \DateTimeInterface $default): Carbon
    {
        return Carbon::parse(self::date($value, $default->format("Y-m-d")))->endOfDay();
    }
}

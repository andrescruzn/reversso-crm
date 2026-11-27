<?php

declare(strict_types=1);

namespace App\Common\Support;

final class Csv
{
    /**
     * Evita "inyección de fórmulas": Excel ejecuta celdas que empiezan con
     * = + - @ (o tab/CR). Se antepone un apóstrofo para que se lean como texto.
     */
    public static function safe(mixed $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)
            ? "'" . $value
            : $value;
    }
}

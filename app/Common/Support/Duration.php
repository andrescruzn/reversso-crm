<?php

declare(strict_types=1);

namespace App\Common\Support;

/**
 * Formato de duraciones para pantallas y CSV. Los services entregan horas
 * decimales; el formato vive aquí (presentación), no en los services.
 */
final class Duration
{
    /** 7.5 → "7h 30m" */
    public static function hours(float $hours): string
    {
        $minutes = (int) round($hours * 60);

        return sprintf('%dh %02dm', intdiv($minutes, 60), $minutes % 60);
    }
}

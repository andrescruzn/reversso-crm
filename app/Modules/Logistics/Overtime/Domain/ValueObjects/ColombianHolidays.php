<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Overtime\Domain\ValueObjects;

use Carbon\CarbonImmutable;

/**
 * Festivos oficiales de Colombia (Ley 51 de 1983 — "Ley Emiliani").
 *
 * - Fijos: 1 ene, 1 may, 20 jul, 7 ago, 8 dic, 25 dic.
 * - Trasladables al lunes siguiente: 6 ene (Reyes), 19 mar (San José),
 *   29 jun (San Pedro y San Pablo), 15 ago (Asunción), 12 oct (Raza),
 *   1 nov (Todos los Santos), 11 nov (Independencia de Cartagena).
 * - Según la Pascua: Jueves y Viernes Santo (no se trasladan), y
 *   Ascensión (+43), Corpus Christi (+64) y Sagrado Corazón (+71) en lunes.
 *
 * Se calculan, no se guardan: no hay tabla que mantener año a año.
 */
final class ColombianHolidays
{
    /** @var array<int, array<string, string>> año => [Y-m-d => nombre] */
    private static array $cache = [];

    public static function isHoliday(string $date): bool
    {
        $year = (int) substr($date, 0, 4);

        return isset(self::forYear($year)[$date]);
    }

    /**
     * @return array<string, string> [Y-m-d => nombre]
     */
    public static function forYear(int $year): array
    {
        if (isset(self::$cache[$year])) {
            return self::$cache[$year];
        }

        $d = static fn (int $m, int $day) => CarbonImmutable::create($year, $m, $day);
        $nextMonday = static fn (CarbonImmutable $date) => $date->isMonday() ? $date : $date->next(CarbonImmutable::MONDAY);

        $easter = self::easterSunday($year);

        $holidays = [
            [$d(1, 1), 'Año Nuevo'],
            [$nextMonday($d(1, 6)), 'Reyes Magos'],
            [$nextMonday($d(3, 19)), 'San José'],
            [$easter->subDays(3), 'Jueves Santo'],
            [$easter->subDays(2), 'Viernes Santo'],
            [$d(5, 1), 'Día del Trabajo'],
            [$easter->addDays(43), 'Ascensión del Señor'],
            [$easter->addDays(64), 'Corpus Christi'],
            [$easter->addDays(71), 'Sagrado Corazón'],
            [$nextMonday($d(6, 29)), 'San Pedro y San Pablo'],
            [$d(7, 20), 'Independencia de Colombia'],
            [$d(8, 7), 'Batalla de Boyacá'],
            [$nextMonday($d(8, 15)), 'Asunción de la Virgen'],
            [$nextMonday($d(10, 12)), 'Día de la Raza'],
            [$nextMonday($d(11, 1)), 'Todos los Santos'],
            [$nextMonday($d(11, 11)), 'Independencia de Cartagena'],
            [$d(12, 8), 'Inmaculada Concepción'],
            [$d(12, 25), 'Navidad'],
        ];

        $map = [];
        foreach ($holidays as [$date, $name]) {
            $map[$date->toDateString()] = $name;
        }
        ksort($map);

        return self::$cache[$year] = $map;
    }

    /**
     * Domingo de Pascua (algoritmo gregoriano anónimo / Meeus-Jones-Butcher).
     */
    public static function easterSunday(int $year): CarbonImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return CarbonImmutable::create($year, $month, $day);
    }
}

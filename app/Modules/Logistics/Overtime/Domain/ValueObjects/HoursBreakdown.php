<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Overtime\Domain\ValueObjects;

/**
 * Horas de un periodo (una jornada o un rango) agrupadas como las usa el
 * negocio, a partir del desglose de OvertimeCalculatorService.
 *
 * Antes esta suma estaba copiada 3 veces (reporte resumen, reporte detalle
 * y CSV); vive aquí para que las tres salidas no puedan diferir.
 *
 * Todas las cifras están en horas decimales (sin formato de UI).
 */
final readonly class HoursBreakdown
{
    /**
     * Las 8 categorías que liquida la nómina, en el orden del reporte:
     * clave del calculador → nombre para contabilidad.
     */
    public const CATEGORIES = [
        'regular_day'            => 'Ordinaria diurna',
        'regular_night'          => 'Ordinaria nocturna',
        'holiday_day'            => 'Dominical/festiva diurna',
        'holiday_night'          => 'Dominical/festiva nocturna',
        'overtime_day'           => 'Extra diurna',
        'overtime_night'         => 'Extra nocturna',
        'overtime_holiday_day'   => 'Extra dominical/festiva diurna',
        'overtime_holiday_night' => 'Extra dominical/festiva nocturna',
    ];

    private function __construct(
        public float $regular,          // ordinarias (día + noche)
        public float $holiday,          // dominical/festivo ordinario
        public float $overtimeHoliday,  // dominical/festivo que además es extra
        public float $overtime,         // toda la extra (incluye overtimeHoliday)
        public float $total,
        /** @var array<string, float> horas por cada clave de CATEGORIES */
        public array $byCategory = [],
    ) {}

    /**
     * @param array<string, float|int> $b claves regular_day, holiday_night, overtime_day…
     */
    public static function fromArray(array $b, float $total): self
    {
        $overtimeHoliday = (float) (($b['overtime_holiday_day'] ?? 0) + ($b['overtime_holiday_night'] ?? 0));

        return new self(
            regular: (float) (($b['regular_day'] ?? 0) + ($b['regular_night'] ?? 0)),
            holiday: (float) (($b['holiday_day'] ?? 0) + ($b['holiday_night'] ?? 0)),
            overtimeHoliday: $overtimeHoliday,
            overtime: (float) (($b['overtime_day'] ?? 0) + ($b['overtime_night'] ?? 0)) + $overtimeHoliday,
            total: $total,
            byCategory: array_map(fn ($key) => (float) ($b[$key] ?? 0), array_combine(array_keys(self::CATEGORIES), array_keys(self::CATEGORIES))),
        );
    }

    /** Desglose de una jornada: `by_attendance[id]` trae su propio total_hours. */
    public static function fromAttendance(array $b): self
    {
        return self::fromArray($b, (float) ($b['total_hours'] ?? 0));
    }

    public static function empty(): self
    {
        return self::fromArray([], 0.0);
    }

    /** Lo que la UI muestra como "extras / recargos": dominical/festivo + extra. */
    public function extra(): float
    {
        return $this->holiday + $this->overtime;
    }

    /** ¿Hubo algún minuto dominical o festivo? */
    public function hasHoliday(): bool
    {
        return ($this->holiday + $this->overtimeHoliday) > 0;
    }
}

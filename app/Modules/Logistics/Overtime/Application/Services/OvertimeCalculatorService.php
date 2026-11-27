<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Overtime\Application\Services;

use App\Common\Services\ServiceResult;
use App\Modules\Logistics\Attendance\Domain\Contracts\AttendanceRepositoryInterface;
use App\Modules\Logistics\Overtime\Domain\ValueObjects\ColombianHolidays;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Cálculo de horas ordinarias, extra y recargos (Colombia).
 *
 * REGLA (definida por la empresa):
 *  - Un segundo trabajado es EXTRA si el turno ya lleva más de
 *    `overtime.shift_limit_hours` (8 h) ordinarias, o si la semana ISO
 *    (lunes a domingo) ya superó el límite legal vigente en esa fecha
 *    (`overtime.weekly_limits`: 47 → 46 → 44 → 42 h). Lo que ocurra primero.
 *  - El contador del turno NO se reinicia a medianoche (un turno de 20:00 a
 *    08:00 tiene 8 h ordinarias y 4 h extra).
 *  - Dominical/festivo: domingo, festivo oficial de Colombia (calculado) o la
 *    marca manual `is_holiday` (solo para el día en que empezó el turno).
 *    Domingos y festivos también generan horas extra (overtime_holiday_*).
 *  - Nocturno: desde `night.start_hour` (19:00 desde `night.effective_from`,
 *    21:00 antes) hasta `night.end_hour` (06:00).
 *
 * RANGO: un turno pertenece al rango por su hora de ENTRADA (check_in).
 * Para que el límite semanal sea correcto se leen también los turnos de la
 * semana anteriores al inicio del rango (solo como contexto, no se suman).
 *
 * Se cuentan segundos (no minutos truncados) y se convierte a horas al final.
 */
final class OvertimeCalculatorService
{
    private const SECONDS_PER_HOUR = 3600;
    private const CACHE_PREFIX = 'overtime_v2';

    /** @var array<int, array{from: Carbon, to: ?Carbon, seconds: int}>|null */
    private ?array $weeklyLimits = null;

    private ?array $nightConfig = null;

    public function __construct(
        private readonly AttendanceRepositoryInterface $attendanceRepository
    ) {}

    // ======================================================================
    // API pública
    // ======================================================================

    /**
     * Totales del rango para un usuario.
     */
    public function calculateOvertime(int $userId, string $startDate, string $endDate): ServiceResult
    {
        $data = Cache::remember(
            $this->cacheKey('summary', $userId, $startDate, $endDate),
            now()->addMinutes(10),
            function () use ($userId, $startDate, $endDate) {
                $r = $this->compute($userId, $startDate, $endDate);

                return [
                    'period'      => ['start_date' => $startDate, 'end_date' => $endDate],
                    'total_hours' => round($this->sumBreakdownHours($r['totals']), 2),
                    'breakdown'   => $r['totals'],
                    'surcharges'  => $r['surcharges'],
                ];
            }
        );

        return ServiceResult::ok(data: $data, message: 'Cálculo Colombia completado');
    }

    /**
     * Totales + desglose por día calendario + desglose por jornada (id).
     *
     * - `daily[Y-m-d]`: horas trabajadas en ese día calendario (un turno que
     *   cruza medianoche reparte sus horas entre ambos días).
     * - `by_attendance[id]`: horas de cada jornada (usar este para filas de
     *   reportes/CSV, así dos jornadas el mismo día no se duplican).
     */
    public function calculateOvertimeDailyBreakdown(int $userId, string $startDate, string $endDate): ServiceResult
    {
        $data = Cache::remember(
            $this->cacheKey('daily', $userId, $startDate, $endDate),
            now()->addMinutes(10),
            function () use ($userId, $startDate, $endDate) {
                $r = $this->compute($userId, $startDate, $endDate);

                return [
                    'period'        => ['start_date' => $startDate, 'end_date' => $endDate],
                    'daily'         => $r['daily'],
                    'by_attendance' => $r['by_attendance'],
                    'totals'        => [
                        'total_hours' => round($this->sumBreakdownHours($r['totals']), 2),
                        'breakdown'   => $r['totals'],
                    ],
                ];
            }
        );

        return ServiceResult::ok(data: $data, message: 'Cálculo diario Colombia completado');
    }

    /**
     * Invalidar TODO el caché de un usuario incrementando su versión.
     *
     * NOTA: Cache::increment() falla silenciosamente con el driver 'database'
     * cuando el key no existe. Se usa put() explícito para garantizar el incremento.
     */
    public static function clearCacheForUser(int $userId): void
    {
        $key = "overtime_version:{$userId}";
        $current = (int) Cache::get($key, 0);
        Cache::put($key, $current + 1, now()->addDays(90));
    }

    // ======================================================================
    // Núcleo del cálculo
    // ======================================================================

    /**
     * @return array{totals: array, daily: array, by_attendance: array, surcharges: array}
     */
    private function compute(int $userId, string $startDate, string $endDate): array
    {
        $from = Carbon::parse($startDate)->startOfDay();
        $to = Carbon::parse($endDate)->endOfDay();

        // Contexto: desde el lunes de la semana del inicio del rango
        $contextStart = $from->copy()->startOfWeek(Carbon::MONDAY);

        $attendances = $this->attendanceRepository
            ->getClosedByUserAndDateRange($userId, $contextStart->toDateString(), $endDate)
            ->sortBy(fn ($a) => Carbon::parse($a->check_in)->getTimestamp())
            ->values();

        $totals = $this->emptyBreakdown();
        $daily = [];
        $byAttendance = [];
        $holidayRateSeconds = ['holiday_day' => 0.0, 'holiday_night' => 0.0];

        $shiftLimit = (int) round((float) config('overtime.shift_limit_hours', 8) * self::SECONDS_PER_HOUR);
        $weekOrdinary = []; // "YYYY-WW" => segundos ordinarios acumulados

        foreach ($attendances as $attendance) {
            $start = Carbon::parse($attendance->check_in);
            $end = Carbon::parse($attendance->check_out);

            if ($end->lessThanOrEqualTo($start)) {
                continue;
            }

            $inRange = $start->betweenIncluded($from, $to);
            $flagDate = ((bool) ($attendance->is_holiday ?? false)) ? $start->toDateString() : null;
            $id = $attendance->id ?? null;

            $shiftOrdinary = 0;
            $cursor = $start->copy();

            while ($cursor->lessThan($end)) {
                $boundary = $this->nextBoundary($cursor, $end);
                $seconds = $cursor->diffInSeconds($boundary, true);
                $seconds = (int) round($seconds);

                if ($seconds <= 0) {
                    $cursor = $boundary;

                    continue;
                }

                $date = $cursor->toDateString();
                $weekKey = $cursor->isoFormat('GGGG-WW');
                $isNight = $this->isNight($cursor);
                $isHoliday = $cursor->isSunday() || ColombianHolidays::isHoliday($date) || $date === $flagDate;

                // Parte ordinaria = lo que cabe en el límite del turno Y de la semana
                $weekUsed = $weekOrdinary[$weekKey] ?? 0;
                $available = max(0, min($shiftLimit - $shiftOrdinary, $this->weeklyLimitSeconds($cursor) - $weekUsed));
                $ordinary = min($seconds, $available);
                $overtime = $seconds - $ordinary;

                $shiftOrdinary += $ordinary;
                $weekOrdinary[$weekKey] = $weekUsed + $ordinary;

                if ($inRange) {
                    foreach ([[$ordinary, false], [$overtime, true]] as [$secs, $isOvertime]) {
                        if ($secs <= 0) {
                            continue;
                        }

                        $bucket = $this->resolveBucket($isHoliday, $isNight, $isOvertime);

                        $totals[$bucket] += $secs;

                        $daily[$date] ??= $this->emptyBreakdown();
                        $daily[$date][$bucket] += $secs;

                        if ($id !== null) {
                            $byAttendance[$id] ??= $this->emptyBreakdown();
                            $byAttendance[$id][$bucket] += $secs;
                        }

                        if (isset($holidayRateSeconds[$bucket])) {
                            $holidayRateSeconds[$bucket] += $secs * $this->holidaySurchargeFor($cursor);
                        }
                    }
                }

                $cursor = $boundary;
            }
        }

        ksort($daily);

        return [
            'totals'        => $this->secondsToHours($totals),
            'daily'         => array_map(fn ($b) => $this->withTotal($this->secondsToHours($b)), $daily),
            'by_attendance' => array_map(fn ($b) => $this->withTotal($this->secondsToHours($b)), $byAttendance),
            'surcharges'    => $this->calculateSurcharges($totals, $holidayRateSeconds),
        ];
    }

    /**
     * Siguiente frontera: medianoche (cambia día/semana/festivo), inicio o fin
     * de la franja nocturna, o el fin del turno.
     */
    private function nextBoundary(Carbon $cursor, Carbon $end): Carbon
    {
        $night = $this->nightConfig();
        $candidates = [
            $cursor->copy()->addDay()->startOfDay(),
            $cursor->copy()->startOfDay()->addHours($this->nightStartHour($cursor)),
            $cursor->copy()->startOfDay()->addHours((int) $night['end_hour']),
        ];

        $next = $end->copy();
        foreach ($candidates as $c) {
            if ($c->greaterThan($cursor) && $c->lessThan($next)) {
                $next = $c;
            }
        }

        return $next;
    }

    // ======================================================================
    // Reglas por fecha
    // ======================================================================

    private function nightConfig(): array
    {
        if ($this->nightConfig === null) {
            $cfg = (array) config('overtime.night');
            $cfg['effective_from_ts'] = Carbon::parse((string) $cfg['effective_from'])->startOfDay()->getTimestamp();
            $this->nightConfig = $cfg;
        }

        return $this->nightConfig;
    }

    /** 19:00 desde la entrada en vigencia de la Ley 2466; 21:00 antes. */
    private function nightStartHour(Carbon $at): int
    {
        $cfg = $this->nightConfig();

        return $at->getTimestamp() >= $cfg['effective_from_ts'] ? (int) $cfg['start_hour'] : 21;
    }

    private function isNight(Carbon $at): bool
    {
        $hour = (int) $at->hour;

        return $hour >= $this->nightStartHour($at) || $hour < (int) $this->nightConfig()['end_hour'];
    }

    private function weeklyLimitSeconds(Carbon $at): int
    {
        if ($this->weeklyLimits === null) {
            $this->weeklyLimits = array_map(fn ($l) => [
                'from'    => Carbon::parse((string) $l['from'])->startOfDay(),
                'to'      => !empty($l['to']) ? Carbon::parse((string) $l['to'])->endOfDay() : null,
                'seconds' => (int) round((float) $l['hours'] * self::SECONDS_PER_HOUR),
            ], (array) config('overtime.weekly_limits', []));
        }

        foreach ($this->weeklyLimits as $l) {
            if ($at->greaterThanOrEqualTo($l['from']) && ($l['to'] === null || $at->lessThanOrEqualTo($l['to']))) {
                return $l['seconds'];
            }
        }

        return 48 * self::SECONDS_PER_HOUR; // antes de la Ley 2101
    }

    /** Recargo dominical/festivo vigente en la fecha trabajada (80% → 90% → 100%). */
    private function holidaySurchargeFor(Carbon $at): float
    {
        $value = 0.75;

        foreach ((array) config('overtime.holiday_surcharge_steps') as $step) {
            if ($at->greaterThanOrEqualTo(Carbon::parse((string) $step['from'])->startOfDay())) {
                $value = (float) $step['value'];
            }
        }

        return $value;
    }

    // ======================================================================
    // Helpers de formato
    // ======================================================================

    private function resolveBucket(bool $isHoliday, bool $isNight, bool $isOvertime): string
    {
        if ($isHoliday) {
            if ($isOvertime) {
                return $isNight ? 'overtime_holiday_night' : 'overtime_holiday_day';
            }

            return $isNight ? 'holiday_night' : 'holiday_day';
        }

        if ($isOvertime) {
            return $isNight ? 'overtime_night' : 'overtime_day';
        }

        return $isNight ? 'regular_night' : 'regular_day';
    }

    private function emptyBreakdown(): array
    {
        return [
            'regular_day'            => 0,
            'regular_night'          => 0,
            'holiday_day'            => 0,
            'holiday_night'          => 0,
            'overtime_day'           => 0,
            'overtime_night'         => 0,
            'overtime_holiday_day'   => 0,
            'overtime_holiday_night' => 0,
        ];
    }

    private function secondsToHours(array $seconds): array
    {
        return array_map(fn ($s) => round(((int) $s) / self::SECONDS_PER_HOUR, 4), $seconds);
    }

    private function withTotal(array $hours): array
    {
        $hours['total_hours'] = round($this->sumBreakdownHours($hours), 4);

        return $hours;
    }

    private function sumBreakdownHours(array $breakdownHours): float
    {
        unset($breakdownHours['total_hours']);

        return array_sum(array_map(fn ($v) => (float) $v, $breakdownHours));
    }

    /**
     * Recargos informativos. El dominical/festivo es el promedio ponderado de
     * la tasa vigente en cada fecha trabajada (un periodo puede cruzar el 1 jul).
     */
    private function calculateSurcharges(array $totalsSeconds, array $holidayRateSeconds): array
    {
        $night = (float) $this->nightConfig()['surcharge'];
        $ot = (array) config('overtime.overtime_surcharges');
        $hours = $this->secondsToHours($totalsSeconds);

        $holidayRate = function (string $bucket) use ($totalsSeconds, $holidayRateSeconds): float {
            return $totalsSeconds[$bucket] > 0
                ? $holidayRateSeconds[$bucket] / $totalsSeconds[$bucket]
                : $this->holidaySurchargeFor(Carbon::now());
        };

        $row = fn (string $bucket, float $pct) => [
            'hours'      => round($hours[$bucket], 2),
            'percentage' => round($pct * 100, 2),
            'multiplier' => round(1 + $pct, 4),
        ];

        return [
            'regular_night'          => $row('regular_night', $night),
            'holiday_day'            => $row('holiday_day', $holidayRate('holiday_day')),
            'holiday_night'          => $row('holiday_night', $holidayRate('holiday_night') + $night),
            'overtime_day'           => $row('overtime_day', (float) $ot['day']),
            'overtime_night'         => $row('overtime_night', (float) $ot['night']),
            'overtime_holiday_day'   => $row('overtime_holiday_day', (float) $ot['holiday_day']),
            'overtime_holiday_night' => $row('overtime_holiday_night', (float) $ot['holiday_night']),
        ];
    }

    private function cacheKey(string $kind, int $userId, string $startDate, string $endDate): string
    {
        $v = (int) Cache::get("overtime_version:{$userId}", 0);

        return self::CACHE_PREFIX . ":{$kind}:{$userId}:v{$v}:{$startDate}:{$endDate}";
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Attendance\Application\Services;

use App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance;
use App\Modules\Logistics\Overtime\Application\Services\OvertimeCalculatorService;
use App\Modules\Logistics\Overtime\Domain\ValueObjects\HoursBreakdown;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Datos del reporte de asistencia del administrador (pantalla y CSV).
 *
 * Devuelve datos crudos (HoursBreakdown en horas decimales); el formato lo
 * pone la capa de presentación.
 *
 * Filtros: ['user_id' => ?int, 'from' => 'Y-m-d', 'to' => 'Y-m-d'].
 */
final class AttendanceReportService
{
    public function __construct(private readonly OvertimeCalculatorService $overtime) {}

    /**
     * Jornadas del rango con el nombre del conductor (`user_name`).
     */
    public function query(array $filters): Builder
    {
        $query = UserAttendance::query()
            ->join('users', 'users.id', '=', 'user_attendance.user_id')
            ->select('user_attendance.*', 'users.name as user_name')
            ->whereBetween('user_attendance.check_in', [
                Carbon::parse($filters['from'])->startOfDay()->toDateTimeString(),
                Carbon::parse($filters['to'])->endOfDay()->toDateTimeString(),
            ]);

        if (!empty($filters['user_id'])) {
            $query->where('user_attendance.user_id', (int) $filters['user_id']);
        }

        return $query;
    }

    /**
     * Una fila por conductor con sus horas totales del rango, ordenado por nombre.
     *
     * @return Collection<int, object{user_id:int, user_name:string, shifts:int, hours:HoursBreakdown}>
     */
    public function summaryByDriver(array $filters): Collection
    {
        return $this->query($filters)->get()
            ->groupBy('user_id')
            ->map(function (Collection $shifts) use ($filters) {
                $first = $shifts->first();
                $payload = (array) $this->overtime
                    ->calculateOvertime((int) $first->user_id, $filters['from'], $filters['to'])
                    ->data;

                return (object) [
                    'user_id'   => (int) $first->user_id,
                    'user_name' => (string) $first->user_name,
                    'shifts'    => $shifts->count(),
                    'hours'     => HoursBreakdown::fromArray(
                        (array) ($payload['breakdown'] ?? []),
                        (float) ($payload['total_hours'] ?? 0)
                    ),
                ];
            })
            ->values()
            ->sortBy('user_name');
    }

    /**
     * Horas de cada jornada de un conductor. El cálculo usa el rango COMPLETO
     * (no la página visible) para que el límite semanal cuadre.
     *
     * @return array<int, HoursBreakdown> indexado por id de jornada
     */
    public function hoursByAttendance(int $userId, string $from, string $to): array
    {
        $payload = (array) $this->overtime->calculateOvertimeDailyBreakdown($userId, $from, $to)->data;

        return array_map(
            fn ($b) => HoursBreakdown::fromAttendance((array) $b),
            (array) ($payload['by_attendance'] ?? [])
        );
    }

    /**
     * Todas las jornadas del rango para el CSV, cada una con sus horas.
     *
     * @return Collection<int, object{shift:UserAttendance, hours:HoursBreakdown}>
     */
    public function exportRows(array $filters): Collection
    {
        $shifts = $this->query($filters)
            ->orderBy('users.name')
            ->orderBy('user_attendance.check_in')
            ->get();

        $hoursByUser = $shifts->pluck('user_id')->unique()
            ->mapWithKeys(fn ($userId) => [
                $userId => $this->hoursByAttendance((int) $userId, $filters['from'], $filters['to']),
            ]);

        return $shifts->map(fn ($shift) => (object) [
            'shift' => $shift,
            'hours' => $hoursByUser[$shift->user_id][$shift->id] ?? HoursBreakdown::empty(),
        ]);
    }
}

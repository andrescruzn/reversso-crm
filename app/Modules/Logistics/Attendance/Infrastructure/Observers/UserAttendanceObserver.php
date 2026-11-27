<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Attendance\Infrastructure\Observers;

use App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance;
use App\Modules\Logistics\Overtime\Application\Services\OvertimeCalculatorService;

/**
 * Cualquier cambio en una jornada invalida el caché de horas extra de ese
 * conductor. Así ningún flujo nuevo puede "olvidar" limpiarlo.
 * (Cambios hechos directo en la base de datos NO pasan por aquí: para eso
 * está el botón "Refrescar Cálculo" del reporte.)
 */
final class UserAttendanceObserver
{
    public function saved(UserAttendance $attendance): void
    {
        $this->clear($attendance);
    }

    public function deleted(UserAttendance $attendance): void
    {
        $this->clear($attendance);
    }

    public function restored(UserAttendance $attendance): void
    {
        $this->clear($attendance);
    }

    private function clear(UserAttendance $attendance): void
    {
        OvertimeCalculatorService::clearCacheForUser((int) $attendance->user_id);
    }
}

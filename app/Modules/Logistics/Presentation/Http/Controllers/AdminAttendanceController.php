<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Presentation\Http\Controllers;

use App\Common\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance;
use App\Modules\Logistics\Overtime\Application\Services\OvertimeCalculatorService;
use App\Modules\Logistics\TimeTracking\Infrastructure\Models\TimeTracking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * El administrador corrige, cierra o anula jornadas de los conductores.
 * Todo cambio exige un motivo y queda en el historial (tabla audits).
 */
final class AdminAttendanceController extends Controller
{
    public function edit(int $id): View
    {
        $attendance = UserAttendance::with('user')->findOrFail($id);

        return view('modules.logistics.admin.attendance-edit', [
            'attendance' => $attendance,
            'history'    => Audit::historyFor($attendance),
            'maxHours'   => UserAttendance::MAX_SHIFT_HOURS,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $attendance = UserAttendance::findOrFail($id);
        $wasOpen = $attendance->check_out === null;
        $maxHours = UserAttendance::MAX_SHIFT_HOURS;

        $validator = Validator::make($request->all(), [
            'check_in'   => ['required', 'date', 'before_or_equal:now'],
            'check_out'  => ['required', 'date', 'after:check_in', 'before_or_equal:now'],
            'is_holiday' => ['nullable', 'boolean'],
            'reason'     => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'check_in.required'         => 'La entrada es obligatoria.',
            'check_in.before_or_equal'  => 'La entrada no puede estar en el futuro.',
            'check_out.required'        => 'La salida es obligatoria (para cerrar una jornada abierta, indica la hora real de salida).',
            'check_out.after'           => 'La salida debe ser posterior a la entrada.',
            'check_out.before_or_equal' => 'La salida no puede estar en el futuro.',
            'reason.required'           => 'Escribe el motivo de la corrección (queda en el historial).',
            'reason.min'                => 'El motivo es muy corto.',
        ]);

        $validator->after(function ($v) use ($request, $attendance, $maxHours) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $in = Carbon::parse($request->input('check_in'));
            $out = Carbon::parse($request->input('check_out'));

            if ($in->diffInMinutes($out) / 60 > $maxHours) {
                $v->errors()->add('check_out', "Una jornada no puede durar más de {$maxHours} h.");
            }

            if (UserAttendance::overlapsFor((int) $attendance->user_id, $in, $out, (int) $attendance->id)) {
                $v->errors()->add('check_in', 'El horario se cruza con otra jornada de este conductor.');
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $before = Audit::snapshot($attendance);

        $attendance->update([
            'check_in'   => Carbon::parse($request->input('check_in')),
            'check_out'  => Carbon::parse($request->input('check_out')),
            'is_holiday' => $request->boolean('is_holiday'),
            'status'     => 'completed',
        ]);

        Audit::record(
            $attendance,
            $wasOpen ? 'admin_closed' : 'admin_updated',
            $before,
            Audit::snapshot($attendance->fresh()),
            trim((string) $request->input('reason'))
        );

        OvertimeCalculatorService::clearCacheForUser((int) $attendance->user_id);

        return redirect()
            ->route('attendance.admin.edit', $attendance->id)
            ->with('success', $wasOpen ? 'Jornada cerrada.' : 'Jornada corregida.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $attendance = UserAttendance::findOrFail($id);

        $request->validate(
            ['reason' => ['required', 'string', 'min:5', 'max:500']],
            ['reason.required' => 'Escribe el motivo para anular la jornada.', 'reason.min' => 'El motivo es muy corto.'],
        );

        // No dejar viajes "huérfanos" en curso
        $hasActiveTrip = TimeTracking::where('user_id', $attendance->user_id)->whereNull('end_time')->exists();
        if ($attendance->check_out === null && $hasActiveTrip) {
            return back()->with('error', 'El conductor tiene un viaje en curso. Ciérralo antes de anular la jornada.');
        }

        Audit::record($attendance, 'admin_deleted', Audit::snapshot($attendance), null, trim((string) $request->input('reason')));
        $attendance->delete(); // soft delete: se puede recuperar desde la base de datos

        OvertimeCalculatorService::clearCacheForUser((int) $attendance->user_id);

        return redirect()
            ->route('attendance.report', ['user_id' => $attendance->user_id])
            ->with('success', 'Jornada anulada. Queda registrada en el historial.');
    }
}

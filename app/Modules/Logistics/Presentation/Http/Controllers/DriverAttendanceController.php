<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Presentation\Http\Controllers;

use App\Common\Audit\Audit;
use App\Common\Support\DateInput;
use App\Http\Controllers\Controller;
use App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance;
use App\Modules\Logistics\TimeTracking\Domain\Contracts\TimeTrackingRepositoryInterface;
use App\Modules\Users\Infrastructure\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use Illuminate\View\View;

/**
 * Jornadas del conductor: marcar entrada/salida, registrar una jornada
 * pasada, corregirla, borrarla (solo manuales) y ver su historial.
 * Todo opera únicamente sobre las jornadas del usuario autenticado.
 */
final class DriverAttendanceController extends Controller
{
    public function __construct(private readonly TimeTrackingRepositoryInterface $trips) {}

    // ======================================================================
    // Historial
    // ======================================================================

    public function myHistory(Request $request): View
    {
        $userId = (int) Auth::id();

        $from = DateInput::date($request->get('from'), now()->startOfMonth()->toDateString());
        $to   = DateInput::date($request->get('to'), now()->toDateString());

        $closedInRange = fn () => UserAttendance::where('user_id', $userId)
            ->whereNotNull('check_out')
            ->whereBetween('check_in', [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()]);

        $records = $closedInRange()->orderBy('check_in', 'desc')->paginate(15)->withQueryString();

        // Totales del rango completo (sin paginar). Se suma en PHP para no
        // depender de TIMESTAMPDIFF (solo MySQL) y poder probarlo en tests.
        $rangeShifts = $closedInRange()->get(['check_in', 'check_out']);

        $totals = (object) [
            'days'          => $rangeShifts->count(),
            'total_minutes' => (int) $rangeShifts->sum(fn ($r) => (int) floor($r->check_in->diffInMinutes($r->check_out))),
        ];

        return view('modules.attendance.my-history', [
            'records' => $records,
            'filters' => ['from' => $from, 'to' => $to],
            'totals'  => $totals,
        ]);
    }

    // ======================================================================
    // Registro manual, edición y borrado
    // ======================================================================

    public function manualAttendance(Request $request): RedirectResponse
    {
        $userId = (int) Auth::id();

        $validator = $this->shiftValidator(
            $request,
            'Solo puedes registrar jornadas de los últimos ' . UserAttendance::EDIT_WINDOW_DAYS . ' días.'
        );

        $back = fn () => redirect()->back()->withInput()->with('open_modal', 'modal-manual-attendance');

        if ($validator->fails()) {
            return $back()->withErrors($validator->errors(), 'manualAttendance');
        }

        $data = $validator->validated();
        $checkIn  = Carbon::parse($data['check_in']);
        $checkOut = Carbon::parse($data['check_out']);

        if (UserAttendance::overlapsFor($userId, $checkIn, $checkOut)) {
            return $back()->withErrors(
                ['check_in' => 'El rango de horas se solapa con un registro de asistencia existente.'],
                'manualAttendance'
            );
        }

        $created = UserAttendance::create([
            'user_id'    => $userId,
            'check_in'   => $checkIn,
            'check_out'  => $checkOut,
            'is_holiday' => $request->boolean('is_holiday'),
            'status'     => 'completed',
            'is_manual'  => true,
        ]);

        Audit::record($created, 'created', null, Audit::snapshot($created));

        return redirect()->back()->with('success', 'Asistencia registrada correctamente.');
    }

    /**
     * El conductor corrige una jornada propia (entrada, salida, festivo).
     * Solo jornadas cerradas de los últimos UserAttendance::EDIT_WINDOW_DAYS días.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $userId = (int) Auth::id();

        $record = UserAttendance::where('id', $id)->where('user_id', $userId)->first();

        if (!$record) {
            return redirect()->back()->with('error', 'Jornada no encontrada o no tienes permiso para editarla.');
        }

        if ($record->check_out === null) {
            return redirect()->back()->with('error', 'No puedes editar la jornada en curso. Marca la salida primero.');
        }

        if (!$record->isEditableByDriver()) {
            return redirect()->back()->with('error', 'Solo puedes editar jornadas de los últimos ' . UserAttendance::EDIT_WINDOW_DAYS . ' días. Para algo más antiguo, habla con el administrador.');
        }

        $validator = $this->shiftValidator(
            $request,
            'La entrada debe estar dentro de los últimos ' . UserAttendance::EDIT_WINDOW_DAYS . ' días.'
        );

        $back = fn () => redirect()->back()
            ->withInput($request->all() + ['attendance_id' => $id])
            ->with('open_modal', 'modal-edit-attendance');

        if ($validator->fails()) {
            return $back()->withErrors($validator->errors(), 'editAttendance');
        }

        $data = $validator->validated();
        $checkIn  = Carbon::parse($data['check_in']);
        $checkOut = Carbon::parse($data['check_out']);

        if (UserAttendance::overlapsFor($userId, $checkIn, $checkOut, $record->id)) {
            return $back()->withErrors(
                ['check_in' => 'El rango de horas se cruza con otra de tus jornadas.'],
                'editAttendance'
            );
        }

        $before = Audit::snapshot($record);

        $record->update([
            'check_in'   => $checkIn,
            'check_out'  => $checkOut,
            'is_holiday' => $request->boolean('is_holiday'),
            'edited_at'  => now(),
        ]);

        Audit::record($record, 'updated', $before, Audit::snapshot($record->fresh()));

        return redirect()->back()->with('success', 'Jornada actualizada. El administrador la verá marcada como "Editada".');
    }

    public function deleteManual(int $id): RedirectResponse
    {
        $record = UserAttendance::where('id', $id)
            ->where('user_id', (int) Auth::id())
            ->where('status', 'completed')
            ->where('is_manual', true) // solo jornadas registradas manualmente
            ->whereNotNull('check_out')
            ->first();

        if (!$record) {
            return redirect()->back()->with('error', 'Solo puedes eliminar jornadas que registraste manualmente. Si una jornada normal tiene un error, usa "Editar".');
        }

        if (!$record->isEditableByDriver()) {
            return redirect()->back()->with('error', 'Solo puedes eliminar jornadas de los últimos ' . UserAttendance::EDIT_WINDOW_DAYS . ' días. Para algo más antiguo, habla con el administrador.');
        }

        Audit::record($record, 'deleted', Audit::snapshot($record));
        $record->delete();

        return redirect()->back()->with('success', 'Registro de asistencia eliminado. Las horas extra se recalcularán.');
    }

    // ======================================================================
    // Entrada y salida
    // ======================================================================

    public function checkIn(Request $request): RedirectResponse
    {
        $userId = (int) Auth::id();

        // Transacción + bloqueo del usuario: un doble toque no crea dos jornadas.
        $created = DB::transaction(function () use ($userId, $request) {
            User::whereKey($userId)->lockForUpdate()->first();

            if ($this->activeShift($userId)) {
                return false;
            }

            UserAttendance::create([
                'user_id'    => $userId,
                'check_in'   => now(),
                'is_holiday' => $request->has('is_holiday'),
                'status'     => 'active',
            ]);

            return true;
        });

        return $created
            ? redirect()->back()->with('success', 'Jornada iniciada.')
            : redirect()->back()->with('error', 'Ya tienes una jornada activa.');
    }

    public function checkOut(Request $request): RedirectResponse
    {
        $userId = (int) Auth::id();
        $attendance = $this->activeShift($userId);

        if (!$attendance) {
            return redirect()->back()->with('error', 'No hay jornada activa para cerrar.');
        }

        if ($activeTrip = $this->trips->findActiveByUserId($userId)) {
            $tripId = $activeTrip->tracking_number ?? $activeTrip->id;

            return redirect()->back()->with(
                'error',
                "⛔ ALERTA: No puedes cerrar jornada. Tienes el viaje #{$tripId} en curso. Finalízalo primero."
            );
        }

        // Jornada olvidada abierta: cerrar "ahora" inflaría las horas extra
        // (p. ej. viernes → lunes = 72 h). Se pide la hora real de salida.
        $checkIn = Carbon::parse($attendance->check_in);
        $maxHours = UserAttendance::MAX_SHIFT_HOURS;

        if ($checkIn->diffInMinutes(now()) / 60 > $maxHours) {
            $validator = Validator::make($request->all(), [
                'check_out_at' => [
                    'required', 'date',
                    'after:' . $checkIn->toDateTimeString(),
                    'before_or_equal:' . $checkIn->copy()->addHours($maxHours)->toDateTimeString(),
                ],
            ], [
                'check_out_at.required'        => "Tu jornada lleva más de {$maxHours} h abierta. Indica a qué hora saliste realmente.",
                'check_out_at.date'            => 'La hora de salida no es válida.',
                'check_out_at.after'           => 'La salida debe ser posterior a la entrada.',
                'check_out_at.before_or_equal' => "La jornada no puede durar más de {$maxHours} h. Revisa la fecha y hora de salida.",
            ]);

            if ($validator->fails()) {
                return redirect()->route('dashboard')->withInput()->with('error', $validator->errors()->first());
            }

            $attendance->update([
                'check_out' => Carbon::parse($request->input('check_out_at')),
                'status'    => 'completed',
                'edited_at' => now(), // el admin la verá como "Editada": la hora la puso el conductor
            ]);

            Audit::record($attendance, 'late_checkout', null, Audit::snapshot($attendance->fresh()),
                'Jornada abierta más de ' . $maxHours . ' h: el conductor indicó la hora real de salida.');

            return redirect()->route('dashboard')->with('success', 'Jornada cerrada con la hora de salida que indicaste.');
        }

        $attendance->update([
            'check_out' => now(),
            'status'    => 'completed',
        ]);

        return redirect()->route('dashboard')->with('success', 'Jornada finalizada correctamente.');
    }

    // ======================================================================
    // Helpers
    // ======================================================================

    private function activeShift(int $userId): ?UserAttendance
    {
        return UserAttendance::where('user_id', $userId)->whereNull('check_out')->first();
    }

    /**
     * Reglas comunes al registrar o corregir una jornada: dentro de la ventana
     * de edición, nada en el futuro, salida después de la entrada y como
     * máximo UserAttendance::MAX_SHIFT_HOURS de duración.
     */
    private function shiftValidator(Request $request, string $windowMessage): ValidatorInstance
    {
        $validator = Validator::make($request->all(), [
            'check_in'   => ['required', 'date', 'after_or_equal:' . UserAttendance::editWindowStart()->toDateTimeString(), 'before_or_equal:now'],
            'check_out'  => ['required', 'date', 'after:check_in', 'before_or_equal:now'],
            'is_holiday' => ['nullable', 'boolean'],
        ], [
            'check_in.required'         => 'La fecha y hora de entrada es obligatoria.',
            'check_in.date'             => 'La fecha de entrada no es válida.',
            'check_in.after_or_equal'   => $windowMessage,
            'check_in.before_or_equal'  => 'La entrada no puede estar en el futuro.',
            'check_out.required'        => 'La fecha y hora de salida es obligatoria.',
            'check_out.date'            => 'La fecha de salida no es válida.',
            'check_out.after'           => 'La hora de salida debe ser posterior a la de entrada.',
            'check_out.before_or_equal' => 'La salida no puede estar en el futuro.',
        ]);

        $validator->after(function (ValidatorInstance $v) use ($request) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $hours = Carbon::parse($request->input('check_in'))->diffInMinutes(Carbon::parse($request->input('check_out'))) / 60;

            if ($hours > UserAttendance::MAX_SHIFT_HOURS) {
                $v->errors()->add(
                    'check_out',
                    'Una jornada no puede durar más de ' . UserAttendance::MAX_SHIFT_HOURS . ' horas. Revisa la fecha y hora de salida.'
                );
            }
        });

        return $validator;
    }
}

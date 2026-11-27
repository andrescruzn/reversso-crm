<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Presentation\Http\Controllers;

use App\Common\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance;
use App\Modules\Logistics\Overtime\Application\Services\OvertimeCalculatorService;
use App\Modules\Logistics\TimeTracking\Domain\Contracts\TimeTrackingRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use App\Modules\Users\Infrastructure\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AttendanceController extends Controller
{
    /**
     * Repositorio de tracking (viajes) para validaciones al cerrar jornada.
     */
    protected TimeTrackingRepositoryInterface $timeTrackingRepo;

    /**
     * Servicio de cálculo Colombia (nocturno, dominical/festivo, extra real, etc.).
     */
    private readonly OvertimeCalculatorService $overtimeService;

    public function __construct(
        TimeTrackingRepositoryInterface $timeTrackingRepo,
        OvertimeCalculatorService $overtimeService
    ) {
        $this->timeTrackingRepo = $timeTrackingRepo;
        $this->overtimeService = $overtimeService;
    }

    /**
     * Muestra el reporte de asistencia (Admin).
     */
    public function index(Request $request): View
    {
        // =====================================================================
        // 1) Filtros + conductores
        // =====================================================================
        $filters = $this->parseFilters($request);

        $drivers = User::whereHas('roles', fn ($q) => $q->where('name', 'conductor'))
            ->where('is_active', true)
            ->get();

        // Query base usando Eloquent para consistencia
        $query = $this->getRawAttendanceQuery($filters);

        // =====================================================================
        // 2) Lógica de grilla con paginación
        // =====================================================================
        if (!$filters['user_id']) {
            // -----------------------------------------------------------------
            // VISTA RESUMEN (TODOS): una fila por conductor
            // -----------------------------------------------------------------
            $rawRecords = $query->get();

            $data = $rawRecords->groupBy('user_id')->map(function ($group) use ($filters) {
                $first = $group->first();

                // =============================================================
                // Cálculo Colombia por usuario y rango (una sola llamada)
                // =============================================================
                $result = $this->overtimeService->calculateOvertime(
                    (int) $first->user_id,
                    (string) $filters['from'],
                    (string) $filters['to']
                );

                $payload = is_array($result->data) ? $result->data : [];
                $breakdown = isset($payload['breakdown']) && is_array($payload['breakdown'])
                    ? $payload['breakdown']
                    : [];

                $totalHours = (float) ($payload['total_hours'] ?? 0);

                // Ordinarias (día + noche ordinaria)
                $regularHours = (float) (
                    ($breakdown['regular_day'] ?? 0) +
                    ($breakdown['regular_night'] ?? 0)
                );

                // Dominical/festivo ordinario
                $holidayHours = (float) (
                    ($breakdown['holiday_day'] ?? 0) +
                    ($breakdown['holiday_night'] ?? 0)
                );

                // Dominical/festivo pero además "extra" (por exceder límite semanal)
                $overtimeHolidayHours = (float) (
                    ($breakdown['overtime_holiday_day'] ?? 0) +
                    ($breakdown['overtime_holiday_night'] ?? 0)
                );

                // Extra real (incluye extra normal y extra dominical/festivo)
                $overtimeHours = (float) (
                    ($breakdown['overtime_day'] ?? 0) +
                    ($breakdown['overtime_night'] ?? 0) +
                    $overtimeHolidayHours
                );

                // UI actual: extras/recargos = dominical/festivo + overtime real
                $extraForUi = $holidayHours + $overtimeHours;

                // ✅ Aunque en resumen no muestres badge, dejamos flag correcto
                $isHolidayEffective = ($holidayHours + $overtimeHolidayHours) > 0;

                return (object) [
                    'user_id'       => (int) $first->user_id,
                    'user_name'     => (string) $first->user_name,
                    'date'          => null,
                    'check_in'      => null,
                    'check_out'     => null,
                    'is_holiday'    => false,
                    'is_summary'    => true,

                    // ✅ Dominical/festivo detectado por cálculo (incluye overtime_holiday)
                    'is_holiday_effective' => $isHolidayEffective,

                    'hours_regular' => $this->formatHoursToTime($regularHours),
                    'hours_extra'   => $this->formatHoursToTime($extraForUi),
                    'total_day'     => $this->formatHoursToTime($totalHours),

                    // opcionales
                    'regular_day'    => $this->formatHoursToTime((float) ($breakdown['regular_day'] ?? 0)),
                    'regular_night'  => $this->formatHoursToTime((float) ($breakdown['regular_night'] ?? 0)),
                    'holiday_day'    => $this->formatHoursToTime((float) ($breakdown['holiday_day'] ?? 0)),
                    'holiday_night'  => $this->formatHoursToTime((float) ($breakdown['holiday_night'] ?? 0)),
                    'overtime_total' => $this->formatHoursToTime($overtimeHours),
                ];
            })->values()->sortBy('user_name');

            // Paginación manual del resumen
            $currentPage = LengthAwarePaginator::resolveCurrentPage();
            $perPage = 15;

            $currentPageItems = $data->slice(($currentPage - 1) * $perPage, $perPage)->all();

            $attendances = new LengthAwarePaginator($currentPageItems, count($data), $perPage);
            $attendances->setPath($request->url())->appends($request->all());
        } else {
            // -----------------------------------------------------------------
            // VISTA DETALLE (UN USUARIO): detalle por día (paginado)
            // -----------------------------------------------------------------

            // ✅ 1) Paginamos los registros (solo afecta lo que se ve)
            $rawPaginator = $query->orderBy('check_in', 'desc')->paginate(15)->appends($request->all());

            // ✅ 2) El cálculo Colombia debe hacerse con rango COMPLETO
            //     para que "extra real semanal" cuadre.
            $dailyResult = $this->overtimeService->calculateOvertimeDailyBreakdown(
                (int) $filters['user_id'],
                (string) $filters['from'],
                (string) $filters['to']
            );

            $dailyPayload = is_array($dailyResult->data) ? $dailyResult->data : [];
            $byAttendance = (array) ($dailyPayload['by_attendance'] ?? []);

            $transformedItems = collect($rawPaginator->items())->map(function ($item) use ($byAttendance) {
                // Horas de ESTA jornada (con contexto semanal). Por id y no por fecha:
                // dos jornadas el mismo día no se duplican y un turno nocturno no pierde
                // las horas después de medianoche.
                $breakdown = (isset($byAttendance[$item->id]) && is_array($byAttendance[$item->id]))
                    ? $byAttendance[$item->id]
                    : [];

                $totalHours = (float) ($breakdown['total_hours'] ?? 0);

                $regularHours = (float) (
                    ($breakdown['regular_day'] ?? 0) +
                    ($breakdown['regular_night'] ?? 0)
                );

                $holidayHours = (float) (
                    ($breakdown['holiday_day'] ?? 0) +
                    ($breakdown['holiday_night'] ?? 0)
                );

                $overtimeHolidayHours = (float) (
                    ($breakdown['overtime_holiday_day'] ?? 0) +
                    ($breakdown['overtime_holiday_night'] ?? 0)
                );

                $overtimeHours = (float) (
                    ($breakdown['overtime_day'] ?? 0) +
                    ($breakdown['overtime_night'] ?? 0) +
                    $overtimeHolidayHours
                );

                $extraForUi = $holidayHours + $overtimeHours;

                // ✅ Badge “real”:
                // - si hubo cualquier minuto dominical/festivo (normal u overtime_holiday)
                // - o si en DB quedó marcado is_holiday manualmente
                $isHolidayEffective = (($holidayHours + $overtimeHolidayHours) > 0) || ((bool) $item->is_holiday);

                return (object) [
                    'id'            => (int) $item->id,
                    'user_id'       => (int) $item->user_id,
                    'user_name'     => (string) $item->user_name,
                    'date'          => Carbon::parse($item->check_in),
                    'check_in'      => Carbon::parse($item->check_in)->format('H:i'),
                    'check_out'     => $item->check_out ? Carbon::parse($item->check_out)->format('H:i') : 'PTE',
                    'is_holiday'    => (bool) $item->is_holiday, // flag manual DB
                    'is_summary'    => false,
                    'is_manual'     => (bool) $item->is_manual,
                    'edited_at'     => $item->edited_at ? Carbon::parse($item->edited_at) : null,

                    'is_holiday_effective' => $isHolidayEffective,

                    'hours_regular' => $this->formatHoursToTime($regularHours),
                    'hours_extra'   => $this->formatHoursToTime($extraForUi),
                    'total_day'     => $this->formatHoursToTime($totalHours),

                    // opcionales
                    'regular_day'    => $this->formatHoursToTime((float) ($breakdown['regular_day'] ?? 0)),
                    'regular_night'  => $this->formatHoursToTime((float) ($breakdown['regular_night'] ?? 0)),
                    'holiday_day'    => $this->formatHoursToTime((float) ($breakdown['holiday_day'] ?? 0)),
                    'holiday_night'  => $this->formatHoursToTime((float) ($breakdown['holiday_night'] ?? 0)),
                    'overtime_total' => $this->formatHoursToTime($overtimeHours),
                ];
            });

            $attendances = new LengthAwarePaginator(
                $transformedItems,
                $rawPaginator->total(),
                $rawPaginator->perPage(),
                $rawPaginator->currentPage(),
                ['path' => $request->url(), 'query' => $request->query()]
            );
        }

        return view('modules.logistics.admin.attendance-report', [
            'drivers'     => $drivers,
            'attendances' => $attendances,
            'filters'     => $filters,
        ]);
    }

    /**
     * Exportar reporte a CSV con desglose de horas extras/recargos.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->parseFilters($request);

        $query = UserAttendance::query()
            ->join('users', 'users.id', '=', 'user_attendance.user_id')
            ->select([
                'user_attendance.id',
                'user_attendance.user_id',
                'user_attendance.check_in',
                'user_attendance.check_out',
                'user_attendance.is_holiday',
                'users.name as user_name',
            ])
            ->whereBetween('user_attendance.check_in', [
                Carbon::parse($filters['from'])->startOfDay()->toDateTimeString(),
                Carbon::parse($filters['to'])->endOfDay()->toDateTimeString(),
            ]);

        if (!empty($filters['user_id'])) {
            $query->where('user_attendance.user_id', (int) $filters['user_id']);
        }

        $query->orderBy('users.name', 'asc')->orderBy('user_attendance.check_in', 'asc');

        // Pre-calcular overtime por usuario usando el servicio Colombia
        $records = $query->get();
        $userIds = $records->pluck('user_id')->unique();

        $dailyMaps = [];
        foreach ($userIds as $userId) {
            $result = $this->overtimeService->calculateOvertimeDailyBreakdown(
                (int) $userId,
                (string) $filters['from'],
                (string) $filters['to']
            );
            $payload = is_array($result->data) ? $result->data : [];
            $dailyMaps[$userId] = (array) ($payload['by_attendance'] ?? []);
        }

        $fileName = 'asistencia_' . now()->format('Ymd_His') . '.csv';

        return response()->stream(function () use ($records, $dailyMaps) {
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }

            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, [
                'CONDUCTOR',
                'FECHA',
                'ENTRADA',
                'SALIDA',
                'H. REGULARES',
                'H. EXTRAS / RECARGOS',
                'TIEMPO TOTAL',
                'TIPO',
            ]);

            foreach ($records as $row) {
                $checkIn = Carbon::parse($row->check_in);
                $checkOut = $row->check_out ? Carbon::parse($row->check_out) : null;

                // Horas de esta jornada (por id, no por fecha)
                $breakdown = $dailyMaps[$row->user_id][$row->id] ?? [];

                $regularHours = (float) (($breakdown['regular_day'] ?? 0) + ($breakdown['regular_night'] ?? 0));

                $holidayHours = (float) (($breakdown['holiday_day'] ?? 0) + ($breakdown['holiday_night'] ?? 0));
                $overtimeHolidayHours = (float) (($breakdown['overtime_holiday_day'] ?? 0) + ($breakdown['overtime_holiday_night'] ?? 0));
                $overtimeHours = (float) (($breakdown['overtime_day'] ?? 0) + ($breakdown['overtime_night'] ?? 0) + $overtimeHolidayHours);
                $extraForUi = $holidayHours + $overtimeHours;

                $totalHours = (float) ($breakdown['total_hours'] ?? 0);

                $isHoliday = (($holidayHours + $overtimeHolidayHours) > 0) || ((bool) $row->is_holiday);

                $tipo = 'NORMAL';
                if ($isHoliday && $overtimeHours > 0) {
                    $tipo = 'FESTIVO + EXTRA';
                } elseif ($isHoliday) {
                    $tipo = 'FESTIVO';
                } elseif ($overtimeHours > 0) {
                    $tipo = 'EXTRA';
                }

                fputcsv($file, [
                    \App\Common\Support\Csv::safe($row->user_name),
                    $checkIn->toDateString(),
                    $checkIn->format('H:i'),
                    $checkOut ? $checkOut->format('H:i') : 'PTE',
                    $this->formatHoursToTime($regularHours),
                    $this->formatHoursToTime($extraForUi),
                    $this->formatHoursToTime($totalHours),
                    $tipo,
                ]);

                if (function_exists('ob_flush')) {
                    @ob_flush();
                }
                if (function_exists('flush')) {
                    @flush();
                }
            }

            fclose($file);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Fuerza el recálculo del overtime de un usuario limpiando su caché.
     */
    public function refreshCache(Request $request, int $userId): RedirectResponse
    {
        OvertimeCalculatorService::clearCacheForUser($userId);

        return redirect()->back()->with('success', 'Caché de horas actualizado. Los valores se recalcularán ahora.');
    }

    public function myHistory(Request $request): \Illuminate\View\View
    {
        $userId = (int) Auth::id();

        $from = $request->get('from') ?? now()->startOfMonth()->toDateString();
        $to   = $request->get('to')   ?? now()->toDateString();

        $records = UserAttendance::where('user_id', $userId)
            ->whereNotNull('check_out')
            ->whereBetween('check_in', [
                Carbon::parse($from)->startOfDay(),
                Carbon::parse($to)->endOfDay(),
            ])
            ->orderBy('check_in', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Totales del rango completo (sin paginar)
        $totals = UserAttendance::where('user_id', $userId)
            ->whereNotNull('check_out')
            ->whereBetween('check_in', [
                Carbon::parse($from)->startOfDay(),
                Carbon::parse($to)->endOfDay(),
            ])
            ->selectRaw('COUNT(*) as days, SUM(TIMESTAMPDIFF(MINUTE, check_in, check_out)) as total_minutes')
            ->first();

        return view('modules.attendance.my-history', [
            'records' => $records,
            'filters' => ['from' => $from, 'to' => $to],
            'totals'  => $totals,
        ]);
    }

    public function manualAttendance(Request $request): RedirectResponse
    {
        $userId = (int) Auth::id();

        $windowStart = UserAttendance::editWindowStart();

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'check_in'   => ['required', 'date', 'after_or_equal:' . $windowStart->toDateTimeString(), 'before_or_equal:now'],
            'check_out'  => ['required', 'date', 'after:check_in', 'before_or_equal:now'],
            'is_holiday' => ['nullable', 'boolean'],
        ], [
            'check_in.required'         => 'La fecha y hora de entrada es obligatoria.',
            'check_in.date'             => 'La fecha de entrada no es válida.',
            'check_in.after_or_equal'   => 'Solo puedes registrar jornadas de los últimos ' . UserAttendance::EDIT_WINDOW_DAYS . ' días.',
            'check_in.before_or_equal'  => 'La entrada no puede estar en el futuro.',
            'check_out.required'        => 'La fecha y hora de salida es obligatoria.',
            'check_out.date'            => 'La fecha de salida no es válida.',
            'check_out.after'           => 'La hora de salida debe ser posterior a la de entrada.',
            'check_out.before_or_equal' => 'La salida no puede estar en el futuro.',
        ]);

        $validator->after(fn ($v) => $this->validateMaxShiftLength($v, $request));

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withInput()
                ->with('open_modal', 'modal-manual-attendance')
                ->withErrors($validator->errors(), 'manualAttendance');
        }

        $data = $validator->validated();

        $checkIn  = Carbon::parse($data['check_in']);
        $checkOut = Carbon::parse($data['check_out']);

        // Verificar solapamiento con registros existentes del usuario
        if ($this->hasOverlap($userId, $checkIn, $checkOut)) {
            return redirect()
                ->back()
                ->withInput()
                ->with('open_modal', 'modal-manual-attendance')
                ->withErrors(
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

        OvertimeCalculatorService::clearCacheForUser($userId);

        return redirect()->back()->with('success', 'Asistencia registrada correctamente.');
    }

    /**
     * El conductor corrige una jornada propia (entrada, salida, festivo).
     * Solo jornadas cerradas de los últimos UserAttendance::EDIT_WINDOW_DAYS días.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $userId = (int) Auth::id();

        $record = UserAttendance::where('id', $id)
            ->where('user_id', $userId)
            ->first();

        if (!$record) {
            return redirect()->back()->with('error', 'Jornada no encontrada o no tienes permiso para editarla.');
        }

        if ($record->check_out === null) {
            return redirect()->back()->with('error', 'No puedes editar la jornada en curso. Marca la salida primero.');
        }

        if (!$record->isEditableByDriver()) {
            return redirect()->back()->with('error', 'Solo puedes editar jornadas de los últimos ' . UserAttendance::EDIT_WINDOW_DAYS . ' días. Para algo más antiguo, habla con el administrador.');
        }

        $windowStart = UserAttendance::editWindowStart();

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'check_in'   => ['required', 'date', 'after_or_equal:' . $windowStart->toDateTimeString(), 'before_or_equal:now'],
            'check_out'  => ['required', 'date', 'after:check_in', 'before_or_equal:now'],
            'is_holiday' => ['nullable', 'boolean'],
        ], [
            'check_in.required'        => 'La fecha y hora de entrada es obligatoria.',
            'check_in.date'            => 'La fecha de entrada no es válida.',
            'check_in.after_or_equal'  => 'La entrada debe estar dentro de los últimos ' . UserAttendance::EDIT_WINDOW_DAYS . ' días.',
            'check_in.before_or_equal' => 'La entrada no puede estar en el futuro.',
            'check_out.required'       => 'La fecha y hora de salida es obligatoria.',
            'check_out.date'           => 'La fecha de salida no es válida.',
            'check_out.after'          => 'La hora de salida debe ser posterior a la de entrada.',
            'check_out.before_or_equal'=> 'La salida no puede estar en el futuro.',
        ]);

        $validator->after(fn ($v) => $this->validateMaxShiftLength($v, $request));

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withInput($request->all() + ['attendance_id' => $id])
                ->with('open_modal', 'modal-edit-attendance')
                ->withErrors($validator->errors(), 'editAttendance');
        }

        $data = $validator->validated();
        $checkIn  = Carbon::parse($data['check_in']);
        $checkOut = Carbon::parse($data['check_out']);

        if ($this->hasOverlap($userId, $checkIn, $checkOut, $record->id)) {
            return redirect()
                ->back()
                ->withInput($request->all() + ['attendance_id' => $id])
                ->with('open_modal', 'modal-edit-attendance')
                ->withErrors(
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

        // ⚠️ CRÍTICO: invalidar caché SIEMPRE que se toque user_attendance
        OvertimeCalculatorService::clearCacheForUser($userId);

        return redirect()->back()->with('success', 'Jornada actualizada. El administrador la verá marcada como "Editada".');
    }

    public function deleteManual(int $id): RedirectResponse
    {
        $userId = (int) Auth::id();

        $record = UserAttendance::where('id', $id)
            ->where('user_id', $userId)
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

        // ⚠️ CRÍTICO: invalidar caché SIEMPRE que se toque user_attendance
        OvertimeCalculatorService::clearCacheForUser($userId);

        return redirect()->back()->with('success', 'Registro de asistencia eliminado. Las horas extra se recalcularán.');
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $userId = (int) Auth::id();

        // Transacción + bloqueo del usuario: un doble toque no crea dos jornadas.
        $created = \Illuminate\Support\Facades\DB::transaction(function () use ($userId, $request) {
            User::whereKey($userId)->lockForUpdate()->first();

            if ($this->getActiveAttendance($userId)) {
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

        if (!$created) {
            return redirect()->back()->with('error', 'Ya tienes una jornada activa.');
        }

        OvertimeCalculatorService::clearCacheForUser($userId);

        return redirect()->back()->with('success', 'Jornada iniciada.');
    }

    public function checkOut(Request $request): RedirectResponse
    {
        $userId = (int) Auth::id();
        $attendance = $this->getActiveAttendance($userId);

        if (!$attendance) {
            return redirect()->back()->with('error', 'No hay jornada activa para cerrar.');
        }

        $activeTrip = $this->timeTrackingRepo->findActiveByUserId($userId);

        if ($activeTrip) {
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
            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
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

            OvertimeCalculatorService::clearCacheForUser($userId);

            return redirect()->route('dashboard')->with('success', 'Jornada cerrada con la hora de salida que indicaste.');
        }

        $attendance->update([
            'check_out' => now(),
            'status'    => 'completed',
        ]);

        OvertimeCalculatorService::clearCacheForUser($userId);

        return redirect()->route('dashboard')->with('success', 'Jornada finalizada correctamente.');
    }

    // ======================================================================
    // Helpers Privados
    // ======================================================================

    private function getActiveAttendance(int $userId)
    {
        return UserAttendance::where('user_id', $userId)
            ->whereNull('check_out')
            ->first();
    }

    private function getRawAttendanceQuery(array $filters)
    {
        $query = UserAttendance::query()
            ->join('users', 'users.id', '=', 'user_attendance.user_id')
            ->select('user_attendance.*', 'users.name as user_name')
            ->whereBetween('user_attendance.check_in', [
                Carbon::parse($filters['from'])->startOfDay()->toDateTimeString(),
                Carbon::parse($filters['to'])->endOfDay()->toDateTimeString(),
            ]);

        if (!empty($filters['user_id'])) {
            $query->where('user_attendance.user_id', $filters['user_id']);
        }

        return $query;
    }

    /**
     * Rechaza jornadas más largas que UserAttendance::MAX_SHIFT_HOURS.
     */
    private function validateMaxShiftLength(\Illuminate\Validation\Validator $validator, Request $request): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $hours = Carbon::parse($request->input('check_in'))->diffInMinutes(Carbon::parse($request->input('check_out'))) / 60;

        if ($hours > UserAttendance::MAX_SHIFT_HOURS) {
            $validator->errors()->add(
                'check_out',
                'Una jornada no puede durar más de ' . UserAttendance::MAX_SHIFT_HOURS . ' horas. Revisa la fecha y hora de salida.'
            );
        }
    }

    /**
     * ¿El rango se cruza con otra jornada del usuario? (opcionalmente excluyendo una)
     */
    private function hasOverlap(int $userId, Carbon $checkIn, Carbon $checkOut, ?int $excludeId = null): bool
    {
        return UserAttendance::overlapsFor($userId, $checkIn, $checkOut, $excludeId);
    }

    private function formatHoursToTime(float $hoursDecimal): string
    {
        $totalMinutes = (int) round($hoursDecimal * 60);
        return sprintf('%dh %02dm', (int) floor($totalMinutes / 60), $totalMinutes % 60);
    }

    private function parseFilters(Request $request): array
    {
        return [
            'user_id' => $request->get('user_id'),
            'from'    => $request->get('from') ?? now()->startOfMonth()->toDateString(),
            'to'      => $request->get('to') ?? now()->toDateString(),
        ];
    }
}

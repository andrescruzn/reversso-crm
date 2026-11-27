<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Presentation\Http\Controllers;

use App\Common\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Modules\Logistics\TimeTracking\Application\Actions\StartTrackingAction;
use App\Modules\Logistics\TimeTracking\Application\Actions\EndTrackingAction;
use App\Modules\Logistics\TimeTracking\Infrastructure\Models\TimeTracking;
use App\Modules\Logistics\Fleet\Application\Services\VehicleOdometerService;
use App\Modules\Logistics\Fleet\Infrastructure\Models\Vehicle;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidatorInstance;

/**
 * TimeTrackingController
 * Gestiona el ciclo de vida de los viajes operativos (Tracking).
 *
 * Objetivo UI:
 * - Los errores (validación/negocio) deben verse dentro del modal correspondiente.
 * - Para eso usamos Error Bags separados: startTrip / endTrip
 * - Y una bandera: session('open_modal') para reabrir el modal.
 */
class TimeTrackingController extends Controller
{
    public function __construct(
        private readonly StartTrackingAction $startAction,
        private readonly EndTrackingAction $endAction,
        private readonly VehicleOdometerService $odometer
    ) {}

    /**
     * Inicia un nuevo viaje logístico.
     */
    public function start(Request $request): RedirectResponse
    {
        // ================================================================
        // 1) REGLA: Debe existir jornada activa
        // ================================================================
        $activeAttendance = DB::table('user_attendance')
            ->where('user_id', Auth::id())
            ->where('status', 'active')
            ->whereNull('check_out')
            ->whereNull('deleted_at')
            ->exists();

        if (!$activeAttendance) {
            // ✅ Error dentro del modal START
            return redirect()
                ->back()
                ->withInput()
                ->with('open_modal', 'modal-start-trip')
                ->withErrors(
                    ['attendance' => 'Debes marcar entrada en el Reloj de Personal antes de iniciar un viaje.'],
                    'startTrip'
                );
        }

        // ================================================================
        // 2) VALIDACIÓN (en bag startTrip)
        // ================================================================
        $this->normalizePlateInput($request);

        $validator = Validator::make($request->all(), [
            'vehicle_plate'  => $this->plateRules(),
            'origin'         => ['required', 'string', 'max:255'],
            'start_odometer' => ['required', 'numeric', 'min:0'],
        ], [
            'vehicle_plate.required'  => 'Elige el vehículo.',
            'vehicle_plate.in'        => self::PLATE_NOT_IN_CATALOG,
            'origin.required'         => 'El lugar de origen es obligatorio.',
            'start_odometer.required' => 'El odómetro inicial es obligatorio.',
            'start_odometer.numeric'  => 'El odómetro debe ser un número válido.',
            'start_odometer.min'      => 'El odómetro no puede ser negativo.',
        ]);

        $this->checkOdometerJump($validator, $request, now());

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withInput()
                ->with('open_modal', 'modal-start-trip')
                ->withErrors($validator->errors(), 'startTrip');
        }

        $validated = $validator->validated();

        // ================================================================
        // 3) NORMALIZACIÓN
        // ================================================================
        $vehiclePlate = (string) $validated['vehicle_plate'];
        $origin = trim((string) $validated['origin']);
        $startOdometer = (float) $validated['start_odometer'];

        // ================================================================
        // 4) EJECUCIÓN (Action)
        // ================================================================
        $result = $this->startAction->execute(
            userId: (int) Auth::id(),
            vehiclePlate: $vehiclePlate,
            origin: $origin,
            startOdometer: $startOdometer
        );

        // ✅ Si falla -> modal START
        if ($result->isFailure()) {
            return redirect()
                ->back()
                ->withInput()
                ->with('open_modal', 'modal-start-trip')
                ->withErrors(['start' => $result->message], 'startTrip');
        }

        // ✅ Éxito global (está bien que salga arriba)
        return redirect()
            ->back()
            ->with('success', $result->message);
    }

    /**
     * Finaliza el viaje actual.
     */
    public function end(Request $request): RedirectResponse
    {
        // ================================================================
        // 1) VALIDACIÓN (en bag endTrip)
        // ================================================================
        $validated = $request->validateWithBag('endTrip', [
            'destination'  => ['required', 'string', 'max:255'],
            'end_odometer' => ['required', 'numeric', 'min:0'],
            'observations' => ['nullable', 'string', 'max:1000'],
        ], [
            'destination.required'  => 'El destino final es obligatorio.',
            'end_odometer.required' => 'El odómetro final es obligatorio.',
            'end_odometer.numeric'  => 'El odómetro debe ser un número válido.',
            'end_odometer.min'      => 'El odómetro no puede ser negativo.',
        ]);

        // ================================================================
        // 2) EJECUCIÓN (Action)
        // ================================================================
        $result = $this->endAction->execute(
            userId: (int) Auth::id(),
            destination: trim((string) $validated['destination']),
            endOdometer: (float) $validated['end_odometer'],
            observations: $validated['observations'] ?? null
        );

        // ✅ Si falla -> modal END
        if ($result->isFailure()) {
            return redirect()
                ->back()
                ->withInput()
                ->with('open_modal', 'modal-end-trip')
                ->withErrors(['end_odometer' => $result->message], 'endTrip');
        }

        return redirect()
            ->back()
            ->with('success', $result->message);
    }

    /**
     * Registra un viaje pasado de forma manual (retroactivo).
     */
    public function manualTrip(Request $request): RedirectResponse
    {
        $this->normalizePlateInput($request);

        $validator = Validator::make($request->all(), [
            'vehicle_plate'  => $this->plateRules(),
            'origin'         => ['required', 'string', 'max:255'],
            'destination'    => ['required', 'string', 'max:255'],
            'start_time'     => ['required', 'date', 'before_or_equal:now'],
            'end_time'       => ['required', 'date', 'after:start_time', 'before_or_equal:now'],
            'start_odometer' => ['required', 'numeric', 'min:0'],
            'end_odometer'   => ['required', 'numeric', 'gte:start_odometer'],
            'is_holiday'     => ['nullable', 'boolean'],
            'observations'   => ['nullable', 'string', 'max:1000'],
        ], [
            'vehicle_plate.required'  => 'Elige el vehículo.',
            'vehicle_plate.in'        => self::PLATE_NOT_IN_CATALOG,
            'origin.required'         => 'El punto de origen es obligatorio.',
            'destination.required'    => 'El destino es obligatorio.',
            'start_time.required'     => 'La fecha/hora de inicio es obligatoria.',
            'start_time.date'         => 'La fecha de inicio no es válida.',
            'end_time.required'       => 'La fecha/hora de fin es obligatoria.',
            'end_time.date'           => 'La fecha de fin no es válida.',
            'end_time.after'          => 'La hora de fin debe ser posterior a la de inicio.',
            'start_time.before_or_equal' => 'El inicio no puede estar en el futuro.',
            'end_time.before_or_equal'   => 'El fin no puede estar en el futuro.',
            'start_odometer.required' => 'El odómetro inicial es obligatorio.',
            'start_odometer.numeric'  => 'El odómetro inicial debe ser un número.',
            'end_odometer.required'   => 'El odómetro final es obligatorio.',
            'end_odometer.numeric'    => 'El odómetro final debe ser un número.',
            'end_odometer.gte'        => 'El odómetro final debe ser mayor o igual al inicial.',
        ]);

        $this->checkOdometerJump($validator, $request, $this->parseOrNow($request->input('start_time')));

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withInput()
                ->with('open_modal', 'modal-manual-trip')
                ->withErrors($validator->errors(), 'manualTrip');
        }

        $data = $validator->validated();

        $created = TimeTracking::create([
            'user_id'        => (int) Auth::id(),
            'vehicle_plate'  => (string) $data['vehicle_plate'],
            'origin'         => trim((string) $data['origin']),
            'destination'    => trim((string) $data['destination']),
            'start_time'     => Carbon::parse($data['start_time']),
            'end_time'       => Carbon::parse($data['end_time']),
            'start_odometer' => (int) $data['start_odometer'],
            'end_odometer'   => (int) $data['end_odometer'],
            'is_holiday'     => $request->boolean('is_holiday'),
            'observations'   => $data['observations'] ?? null,
            'approved_by'    => null,
            'approved_at'    => null,
        ]);

        Audit::record($created, 'created', null, Audit::snapshot($created));

        return redirect()->back()->with('success', 'Viaje registrado. Quedará pendiente de aprobación del administrador.');
    }

    /**
     * El conductor corrige un viaje propio cerrado y NO aprobado.
     * Al guardar, el viaje vuelve a "Pendiente" para que el admin lo revise.
     */
    public function updateTrip(Request $request, int $id): RedirectResponse
    {
        $trip = TimeTracking::where('id', $id)
            ->where('user_id', (int) Auth::id())
            ->first();

        if (!$trip) {
            return redirect()->back()->with('error', 'Viaje no encontrado o no tienes permiso para editarlo.');
        }

        if ($trip->end_time === null) {
            return redirect()->back()->with('error', 'No puedes editar un viaje en curso. Finalízalo primero.');
        }

        if ($trip->isApproved()) {
            return redirect()->back()->with('error', 'Este viaje ya fue aprobado y no se puede editar. Pídele al administrador que lo desapruebe para corregirlo.');
        }

        $this->normalizePlateInput($request);

        $validator = Validator::make($request->all(), [
            'vehicle_plate'  => $this->plateRules($trip->vehicle_plate),
            'origin'         => ['required', 'string', 'max:255'],
            'destination'    => ['required', 'string', 'max:255'],
            'start_time'     => ['required', 'date', 'before_or_equal:now'],
            'end_time'       => ['required', 'date', 'after:start_time', 'before_or_equal:now'],
            'start_odometer' => ['required', 'numeric', 'min:0'],
            'end_odometer'   => ['required', 'numeric', 'gte:start_odometer'],
            'is_holiday'     => ['nullable', 'boolean'],
            'observations'   => ['nullable', 'string', 'max:1000'],
        ], [
            'vehicle_plate.required'   => 'Elige el vehículo.',
            'vehicle_plate.in'         => self::PLATE_NOT_IN_CATALOG,
            'origin.required'          => 'El punto de origen es obligatorio.',
            'destination.required'     => 'El destino es obligatorio.',
            'start_time.required'      => 'La fecha/hora de inicio es obligatoria.',
            'start_time.date'          => 'La fecha de inicio no es válida.',
            'start_time.before_or_equal' => 'El inicio no puede estar en el futuro.',
            'end_time.required'        => 'La fecha/hora de fin es obligatoria.',
            'end_time.date'            => 'La fecha de fin no es válida.',
            'end_time.after'           => 'La hora de fin debe ser posterior a la de inicio.',
            'end_time.before_or_equal' => 'El fin no puede estar en el futuro.',
            'start_odometer.required'  => 'El odómetro inicial es obligatorio.',
            'start_odometer.numeric'   => 'El odómetro inicial debe ser un número.',
            'end_odometer.required'    => 'El odómetro final es obligatorio.',
            'end_odometer.numeric'     => 'El odómetro final debe ser un número.',
            'end_odometer.gte'         => 'El odómetro final debe ser mayor o igual al inicial.',
        ]);

        $this->checkOdometerJump($validator, $request, $this->parseOrNow($request->input('start_time')), $trip->id);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withInput($request->all() + ['trip_id' => $id])
                ->with('open_modal', 'modal-edit-trip')
                ->withErrors($validator->errors(), 'editTrip');
        }

        $data = $validator->validated();

        $before = Audit::snapshot($trip);

        $trip->update([
            'vehicle_plate'  => (string) $data['vehicle_plate'],
            'origin'         => trim((string) $data['origin']),
            'destination'    => trim((string) $data['destination']),
            'start_time'     => Carbon::parse($data['start_time']),
            'end_time'       => Carbon::parse($data['end_time']),
            'start_odometer' => (int) $data['start_odometer'],
            'end_odometer'   => (int) $data['end_odometer'],
            'is_holiday'     => $request->boolean('is_holiday'),
            'observations'   => $data['observations'] ?? null,
            // Vuelve a revisión del admin
            'approved_by'    => null,
            'approved_at'    => null,
            'edited_at'      => now(),
        ]);

        Audit::record($trip, 'updated', $before, Audit::snapshot($trip->fresh()));

        return redirect()->back()->with('success', 'Viaje actualizado. Quedó pendiente de aprobación otra vez.');
    }

    /**
     * Elimina un viaje del conductor (cerrado y no aprobado).
     */
    public function deleteManualTrip(int $id): RedirectResponse
    {
        $userId = (int) Auth::id();

        $trip = TimeTracking::where('id', $id)
            ->where('user_id', $userId)
            ->whereNotNull('end_time')
            ->first();

        if (!$trip) {
            return redirect()->back()->with('error', 'Viaje no encontrado o no tienes permiso para eliminarlo.');
        }

        if ($trip->end_time === null) {
            return redirect()->back()->with('error', 'No puedes eliminar un viaje en curso. Finalízalo primero.');
        }

        if ($trip->isApproved()) {
            return redirect()->back()->with('error', 'Este viaje ya fue aprobado y no se puede eliminar. Si tiene un error, pídele al administrador que lo desapruebe.');
        }

        Audit::record($trip, 'deleted', Audit::snapshot($trip));
        $trip->delete();

        return redirect()->back()->with('success', 'Viaje eliminado correctamente.');
    }

    // ======================================================================
    // Vehículo y kilometraje (spec 2026-11-27-catalogo-vehiculos)
    // ======================================================================

    private const PLATE_NOT_IN_CATALOG = 'Elige un vehículo de la lista. Si falta, pídele al administrador que lo agregue en "Vehículos".';

    /** La placa llega como la escribió el navegador; se compara normalizada. */
    private function normalizePlateInput(Request $request): void
    {
        if ($request->filled('vehicle_plate')) {
            $request->merge(['vehicle_plate' => Vehicle::normalizePlate($request->input('vehicle_plate'))]);
        }
    }

    /**
     * Solo placas de vehículos activos. Al editar un viaje se acepta también
     * su placa actual aunque ese vehículo se haya desactivado después.
     */
    private function plateRules(?string $keepPlate = null): array
    {
        $plates = Vehicle::active()->pluck('plate')->all();

        if ($keepPlate) {
            $plates[] = $keepPlate;
        }

        return ['required', 'string', Rule::in($plates)];
    }

    /**
     * Km inicial muy por debajo del último del carro → error `odometer_jump`,
     * salvo que el conductor marque "Confirmo el kilometraje".
     */
    private function checkOdometerJump(ValidatorInstance $validator, Request $request, CarbonInterface $at, ?int $excludeTripId = null): void
    {
        $validator->after(function (ValidatorInstance $v) use ($request, $at, $excludeTripId) {
            if ($v->errors()->isNotEmpty() || $request->boolean('confirm_odometer')) {
                return;
            }

            $message = $this->odometer->backwardsJumpMessage(
                (string) $request->input('vehicle_plate'),
                (int) $request->input('start_odometer'),
                $at,
                $excludeTripId
            );

            if ($message) {
                $v->errors()->add('odometer_jump', $message);
            }
        });
    }

    private function parseOrNow(mixed $value): CarbonInterface
    {
        try {
            return $value ? Carbon::parse((string) $value) : now();
        } catch (\Throwable) {
            return now();
        }
    }
}

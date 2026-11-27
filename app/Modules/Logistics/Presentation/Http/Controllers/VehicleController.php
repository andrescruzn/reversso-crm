<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Logistics\Fleet\Application\Services\VehicleOdometerService;
use App\Modules\Logistics\Fleet\Infrastructure\Models\Vehicle;
use App\Modules\Logistics\TimeTracking\Infrastructure\Models\TimeTracking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Catálogo de vehículos.
 * - Conductor y admin: agregar un carro que no está en la lista (placa + km actual).
 * - Admin: ver el catálogo con su uso, editar la descripción y activar/desactivar.
 */
final class VehicleController extends Controller
{
    /** Modales del conductor desde los que se puede abrir "Agregar vehículo". */
    private const RETURN_MODALS = ['modal-start-trip', 'modal-manual-trip'];

    public function __construct(private readonly VehicleOdometerService $odometer) {}

    public function index(): View
    {
        $vehicles = Vehicle::with('creator')->orderByDesc('is_active')->orderBy('plate')->get();
        $readings = $this->odometer->lastReadings($vehicles->pluck('plate')->all());
        $monthUsage = $this->odometer->usageBetween(now()->startOfMonth(), now());
        $totalTrips = TimeTracking::whereIn('vehicle_plate', $vehicles->pluck('plate'))
            ->selectRaw('vehicle_plate, count(*) as n')
            ->groupBy('vehicle_plate')
            ->pluck('n', 'vehicle_plate');

        return view('modules.logistics.vehicles.index', compact('vehicles', 'readings', 'monthUsage', 'totalTrips'));
    }

    /**
     * Agrega un vehículo. Si viene de un modal del conductor, vuelve a ese
     * modal con la placa elegida y el km sugerido.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['plate' => Vehicle::normalizePlate($request->input('plate'))]);
        $returnModal = in_array($request->input('return_modal'), self::RETURN_MODALS, true) ? $request->input('return_modal') : null;

        $validator = Validator::make($request->all(), [
            'plate'            => ['required', 'regex:' . Vehicle::PLATE_PATTERN, Rule::unique('vehicles', 'plate')],
            'type'             => ['required', Rule::in(array_keys(Vehicle::TYPES))],
            'ownership'        => ['required', Rule::in(array_keys(Vehicle::OWNERSHIPS))],
            'initial_odometer' => ['required', 'integer', 'min:0', 'max:9999999'],
            'description'      => ['nullable', 'string', 'max:100'],
        ], [
            'plate.required'            => 'Escribe la placa.',
            'plate.regex'               => 'La placa debe tener entre 5 y 7 letras o números (ej. ABC123).',
            'plate.unique'              => 'Ese vehículo ya está registrado. Búscalo en la lista (si no aparece, está desactivado: avisa al administrador).',
            'type.required'             => 'Elige si es carro o moto.',
            'type.in'                   => 'Elige si es carro o moto.',
            'ownership.required'        => 'Elige si es de la empresa o particular.',
            'ownership.in'              => 'Elige si es de la empresa o particular.',
            'initial_odometer.required' => 'Escribe el kilometraje actual del vehículo.',
            'initial_odometer.integer'  => 'El kilometraje debe ser un número entero.',
            'initial_odometer.min'      => 'El kilometraje no puede ser negativo.',
            'initial_odometer.max'      => 'Revisa el kilometraje: es demasiado alto.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withInput()
                ->with('open_modal', 'modal-add-vehicle')
                ->withErrors($validator->errors(), 'addVehicle');
        }

        $data = $validator->validated();

        $vehicle = Vehicle::create([
            'plate'            => $data['plate'],
            'type'             => $data['type'],
            'ownership'        => $data['ownership'],
            'description'      => $data['description'] ?? null,
            'initial_odometer' => (int) $data['initial_odometer'],
            'is_active'        => true,
            'created_by'       => Auth::id(),
        ]);

        $message = "Vehículo {$vehicle->plate} agregado.";

        if ($returnModal) {
            // Volver al formulario del viaje con el carro ya elegido
            return redirect()->back()
                ->withInput(['vehicle_plate' => $vehicle->plate, 'start_odometer' => $vehicle->initial_odometer])
                ->with('open_modal', $returnModal)
                ->with('success', $message . ' Ya puedes continuar con el viaje.');
        }

        return redirect()->back()->with('success', $message);
    }

    /** Admin: cambiar el tipo, la propiedad y la descripción. */
    public function update(Request $request, int $id): RedirectResponse
    {
        $vehicle = Vehicle::findOrFail($id);

        $data = $request->validate([
            'type'        => ['required', Rule::in(array_keys(Vehicle::TYPES))],
            'ownership'   => ['required', Rule::in(array_keys(Vehicle::OWNERSHIPS))],
            'description' => ['nullable', 'string', 'max:100'],
        ]);

        $vehicle->update([
            'type'        => $data['type'],
            'ownership'   => $data['ownership'],
            'description' => $data['description'] ?? null,
        ]);

        return redirect()->route('vehicles.index')->with('success', "Vehículo {$vehicle->plate} actualizado.");
    }

    /**
     * Admin: activar o desactivar. Un vehículo con viajes no se borra; desactivado
     * deja de aparecer en la lista del conductor, pero sus viajes no cambian.
     */
    public function toggleActive(int $id): RedirectResponse
    {
        $vehicle = Vehicle::findOrFail($id);
        $vehicle->update(['is_active' => !$vehicle->is_active]);

        return redirect()->route('vehicles.index')->with(
            'success',
            $vehicle->is_active ? "Vehículo {$vehicle->plate} activado." : "Vehículo {$vehicle->plate} desactivado: ya no aparece en la lista de los conductores."
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Presentation\Http\Controllers;

use App\Common\Support\DateInput;
use App\Http\Controllers\Controller;
use App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance;
use App\Modules\Logistics\Fleet\Application\Services\VehicleOdometerService;
use App\Modules\Logistics\Fleet\Infrastructure\Models\Vehicle;
use App\Modules\Logistics\Overtime\Application\Services\OvertimeCalculatorService;
use App\Modules\Logistics\TimeTracking\Domain\Contracts\TimeTrackingRepositoryInterface;
use App\Modules\Logistics\TimeTracking\Infrastructure\Models\TimeTracking;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly OvertimeCalculatorService $overtimeService,
        private readonly TimeTrackingRepositoryInterface $trackingRepository,
        private readonly VehicleOdometerService $odometer
    ) {}

    public function index(): View
    {
        $user = Auth::user();

        // ✅ Admin: NO ve asistencia, NO marca entrada/salida
        if ($user->hasRole('Administrador')) {
            return view('crm.admin_home', [
                'user' => $user,
            ]);
        }

        // ✅ Conductor (y futuros roles operativos): ve asistencia
        return view('crm.home', [
            'user'             => $user,
            'activeAttendance' => UserAttendance::activeFor((int) $user->id),
        ]);
    }

    /**
     * Vista de logística SOLO para CONDUCTOR.
     * REGLA: siempre filtra por usuario autenticado.
     */
    public function logisticsModule(Request $request): View
    {
        $user = Auth::user();

        // ✅ Seguridad: logística operativa es SOLO Conductor
        abort_unless($user->hasRole('Conductor'), 403);

        $from = DateInput::startOfDay($request->get('from'), Carbon::now()->startOfMonth());
        $to = DateInput::endOfDay($request->get('to'), Carbon::now());

        // ✅ Query base: SOLO registros del usuario
        $baseQuery = TimeTracking::query()
            ->where('user_id', (int) $user->id)
            ->whereBetween('start_time', [$from, $to])
            ->orderBy('start_time', 'desc');

        // ✅ Métricas sobre TODO el rango (no sobre el paginado)
        $metrics = $this->getMetrics((clone $baseQuery)->get());

        // ✅ Paginación
        $trips = $baseQuery->paginate(10)->withQueryString();

        // Ubicaciones previas (orígenes + destinos) para autocompletado
        $locations = TimeTracking::where('user_id', (int) $user->id)
            ->selectRaw('DISTINCT origin as location')
            ->union(
                TimeTracking::where('user_id', (int) $user->id)
                    ->whereNotNull('destination')
                    ->selectRaw('DISTINCT destination as location')
            )
            ->pluck('location')
            ->unique()
            ->sort()
            ->values();

        // Vehículos activos del catálogo, con su último km para sugerirlo
        // en "Iniciar viaje" y avisar si el que escriben no cuadra.
        $vehicles = Vehicle::active()->orderBy('plate')->get();
        $readings = $this->odometer->lastReadings($vehicles->pluck('plate')->all());

        $vehicleOptions = $vehicles->map(fn (Vehicle $v) => [
            'plate'       => $v->plate,
            'label'       => $v->label(),
            'type'        => $v->type,
            'type_label'  => $v->typeLabel(),
            'ownership'   => $v->ownership,
            'owner_label' => $v->ownershipLabel(),
            'description' => $v->description,
            'last_km' => $readings[$v->plate]['km'] ?? null,
            'last_at' => isset($readings[$v->plate]) ? $readings[$v->plate]['at']->format('d/m/Y') : null,
        ])->values();

        return view('modules.logistics.dashboard', [
            'user'             => $user,
            'trips'            => $trips,
            'filters'          => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'activeTracking'   => $this->trackingRepository->findActiveByUserId((int) $user->id),
            'activeAttendance' => UserAttendance::activeFor((int) $user->id), // <- para bloquear "Iniciar viaje" si no hay jornada
            'metrics'          => $metrics,
            'locations'        => $locations,
            'vehicleOptions'   => $vehicleOptions,
        ]);
    }

    /**
     * @param Collection<int, mixed> $records
     */
    private function getMetrics($records): array
    {
        return [
            'total_trips' => $records->count(),

            // ✅ suma de km recorridos SOLO en viajes cerrados (con odómetro final)
            'total_km' => (float) $records->sum(function ($t) {
                if ($t->end_odometer === null || $t->start_odometer === null) {
                    return 0;
                }

                return max(0, (int) $t->end_odometer - (int) $t->start_odometer);
            }),

            // ✅ horas SOLO cerradas (con end_time)
            'total_hours' => (float) $records->sum(function ($t) {
                if (!$t->end_time) {
                    return 0;
                }

                return Carbon::parse($t->start_time)->diffInHours(Carbon::parse($t->end_time));
            }),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Fleet\Application\Services;

use App\Modules\Logistics\Fleet\Infrastructure\Models\Vehicle;
use App\Modules\Logistics\TimeTracking\Infrastructure\Models\TimeTracking;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Kilometraje de los vehículos a partir de sus viajes.
 * Fuente única para: sugerir el km inicial al conductor, pedir confirmación
 * ante un salto hacia atrás, la alerta "Km no cuadra" y la pantalla de vehículos.
 */
final class VehicleOdometerService
{
    /**
     * Último viaje cerrado de la placa que terminó antes de `$before`.
     */
    public function previousTrip(string $plate, CarbonInterface $before, ?int $excludeTripId = null): ?TimeTracking
    {
        return TimeTracking::where('vehicle_plate', $plate)
            ->when($excludeTripId, fn ($q) => $q->where('id', '!=', $excludeTripId))
            ->whereNotNull('end_time')
            ->whereNotNull('end_odometer')
            ->where('end_time', '<=', $before)
            ->orderByDesc('end_time')
            ->first();
    }

    /**
     * Última lectura conocida del carro antes de `$at`: la MÁS RECIENTE entre
     * el km final de su último viaje y el km con que se registró en el
     * catálogo (una placa puede tener viajes viejos de antes de registrarse).
     *
     * @return array{km:int, at:CarbonInterface, by:?string, source:string}|null
     */
    public function referenceReading(string $plate, CarbonInterface $at, ?int $excludeTripId = null): ?array
    {
        $trip = $this->previousTrip($plate, $at, $excludeTripId);
        $fromTrip = $trip
            ? ['km' => (int) $trip->end_odometer, 'at' => $trip->end_time, 'by' => $trip->user?->name, 'source' => 'viaje']
            : null;

        $vehicle = Vehicle::where('plate', $plate)->first();
        $fromRegistry = ($vehicle && $vehicle->initial_odometer > 0 && $vehicle->created_at <= $at)
            ? ['km' => $vehicle->initial_odometer, 'at' => $vehicle->created_at, 'by' => $vehicle->creator?->name, 'source' => 'registro']
            : null;

        if ($fromTrip && $fromRegistry) {
            return $fromRegistry['at'] > $fromTrip['at'] ? $fromRegistry : $fromTrip;
        }

        return $fromTrip ?? $fromRegistry;
    }

    /**
     * Mensaje si el km inicial está muy por debajo de la última lectura del
     * carro; null si cuadra. Ver Vehicle::ODOMETER_JUMP_KM.
     */
    public function backwardsJumpMessage(string $plate, int $startKm, CarbonInterface $at, ?int $excludeTripId = null): ?string
    {
        $last = $this->referenceReading($plate, $at, $excludeTripId);

        if (!$last || $startKm >= $last['km'] - Vehicle::ODOMETER_JUMP_KM) {
            return null;
        }

        return sprintf(
            'El km inicial (%s) está %s km por debajo del último registro de %s (%s km, %s). '
            . 'Revisa el número; si es correcto, marca "Confirmo el kilometraje".',
            self::km($startKm),
            self::km($last['km'] - $startKm),
            $plate,
            self::km($last['km']),
            $last['at']->format('d/m/Y')
        );
    }

    /**
     * Última lectura de cada placa (para sugerir el km y para la pantalla de vehículos).
     *
     * @param  array<int, string>  $plates
     * @return array<string, array{km:int, at:CarbonInterface, by:?string, source:string}>
     */
    public function lastReadings(array $plates): array
    {
        $readings = [];

        foreach ($plates as $plate) {
            if ($reading = $this->referenceReading($plate, now()->addYear())) {
                $readings[$plate] = $reading;
            }
        }

        return $readings;
    }

    /**
     * Viajes y km recorridos por placa en un rango (para la pantalla de vehículos).
     *
     * @return Collection<string, object{trips:int, km:int}>
     */
    public function usageBetween(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return TimeTracking::whereNotNull('end_odometer')
            ->whereBetween('start_time', [$from, $to])
            ->get(['vehicle_plate', 'start_odometer', 'end_odometer'])
            ->groupBy('vehicle_plate')
            ->map(fn (Collection $trips) => (object) [
                'trips' => $trips->count(),
                'km'    => (int) $trips->sum(fn ($t) => max(0, (int) $t->end_odometer - (int) $t->start_odometer)),
            ]);
    }

    /** 39902 → "39.902" */
    public static function km(int $km): string
    {
        return number_format($km, 0, ',', '.');
    }
}

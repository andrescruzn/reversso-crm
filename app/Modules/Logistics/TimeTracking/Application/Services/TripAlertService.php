<?php

declare(strict_types=1);

namespace App\Modules\Logistics\TimeTracking\Application\Services;

use App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance;
use App\Modules\Logistics\TimeTracking\Infrastructure\Models\TimeTracking;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Señales para que el admin revise un viaje antes de aprobarlo.
 * No bloquean nada: solo avisan.
 */
final class TripAlertService
{
    /** Margen para no alertar por diferencias de reloj de pocos minutos. */
    private const TOLERANCE_MINUTES = 15;

    public const LABELS = [
        'no_attendance'  => 'Sin jornada',
        'overlap'        => 'Se cruza',
        'odometer'       => 'Km no cuadra',
        'plate_conflict' => 'Placa en uso',
    ];

    /**
     * @return array<int, array<int, array{code: string, label: string, detail: string}>> id viaje => alertas
     */
    public function forMany(Collection $trips): array
    {
        $result = [];
        foreach ($trips as $trip) {
            $result[$trip->id] = $this->for($trip);
        }

        return $result;
    }

    /**
     * @return array<int, array{code: string, label: string, detail: string}>
     */
    public function for(TimeTracking $trip): array
    {
        if ($trip->start_time === null) {
            return [];
        }

        $start = Carbon::parse($trip->start_time);
        $end = $trip->end_time ? Carbon::parse($trip->end_time) : now();
        $alerts = [];

        // 1) El viaje debe caer dentro de una jornada del conductor
        $insideShift = UserAttendance::where('user_id', $trip->user_id)
            ->where('check_in', '<=', $start->copy()->addMinutes(self::TOLERANCE_MINUTES))
            ->where(fn ($q) => $q->whereNull('check_out')
                ->orWhere('check_out', '>=', $end->copy()->subMinutes(self::TOLERANCE_MINUTES)))
            ->exists();

        if (!$insideShift) {
            $alerts[] = $this->alert('no_attendance', 'El viaje no está dentro de ninguna jornada (entrada/salida) del conductor.');
        }

        // 2) No debe cruzarse con otro viaje del mismo conductor
        $overlap = TimeTracking::where('user_id', $trip->user_id)
            ->where('id', '!=', $trip->id)
            ->where('start_time', '<', $end)
            ->where(fn ($q) => $q->whereNull('end_time')->orWhere('end_time', '>', $start))
            ->orderBy('start_time')
            ->first();

        if ($overlap) {
            $alerts[] = $this->alert('overlap', "Se cruza en horario con el viaje #{$overlap->id} del mismo conductor.");
        }

        // 3) Continuidad del odómetro por placa
        if ($trip->vehicle_plate && $trip->start_odometer !== null) {
            $previous = TimeTracking::where('vehicle_plate', $trip->vehicle_plate)
                ->where('id', '!=', $trip->id)
                ->whereNotNull('end_time')
                ->whereNotNull('end_odometer')
                ->where('end_time', '<=', $start)
                ->orderByDesc('end_time')
                ->first();

            if ($previous && (int) $previous->end_odometer > (int) $trip->start_odometer) {
                $alerts[] = $this->alert('odometer', sprintf(
                    'El km inicial (%s) es menor que el km final del viaje anterior de la placa %s (#%d: %s).',
                    number_format((int) $trip->start_odometer), $trip->vehicle_plate, $previous->id, number_format((int) $previous->end_odometer)
                ));
            }
        }

        // 4) La misma placa no puede estar en dos viajes de conductores distintos a la vez
        if ($trip->vehicle_plate) {
            $conflict = TimeTracking::with('user')
                ->where('vehicle_plate', $trip->vehicle_plate)
                ->where('user_id', '!=', $trip->user_id)
                ->where('start_time', '<', $end)
                ->where(fn ($q) => $q->whereNull('end_time')->orWhere('end_time', '>', $start))
                ->first();

            if ($conflict) {
                $alerts[] = $this->alert('plate_conflict', sprintf(
                    'La placa %s estaba al mismo tiempo en el viaje #%d de %s.',
                    $trip->vehicle_plate, $conflict->id, $conflict->user->name ?? 'otro conductor'
                ));
            }
        }

        return $alerts;
    }

    private function alert(string $code, string $detail): array
    {
        return ['code' => $code, 'label' => self::LABELS[$code], 'detail' => $detail];
    }
}

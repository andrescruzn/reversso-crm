<?php

declare(strict_types=1);

namespace App\Modules\Logistics\TimeTracking\Application\Actions;

use App\Common\Services\ServiceResult;
use App\Modules\Logistics\TimeTracking\Domain\Contracts\TimeTrackingRepositoryInterface;
use App\Modules\Users\Infrastructure\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Caso de uso: iniciar tracking.
 *
 * RESPONSABILIDAD:
 * - Validar reglas de negocio del inicio
 * - Persistir el tracking inicial (incluyendo placa)
 */
class StartTrackingAction
{
    public function __construct(
        private readonly TimeTrackingRepositoryInterface $repository
    ) {}

    public function execute(
        int $userId,
        string $vehiclePlate,     // ✅ NUEVO
        string $origin,
        ?float $startOdometer = null,
        bool $isHoliday = false,
        ?string $observations = null
    ): ServiceResult {
        // Transacción + bloqueo de la fila del usuario: si llegan dos toques
        // seguidos (conexión lenta), el segundo espera y ve el viaje ya creado.
        $tracking = DB::transaction(function () use ($userId, $vehiclePlate, $origin, $startOdometer, $isHoliday, $observations) {
            User::whereKey($userId)->lockForUpdate()->first();

            if ($this->repository->findActiveByUserId($userId)) {
                return null;
            }

            return $this->repository->create([
                'user_id'        => $userId,
                'start_time'     => now(),
                'origin'         => $origin,
                'vehicle_plate'  => $vehiclePlate,
                'start_odometer' => (int) ($startOdometer ?? 0),
                'is_holiday'     => $isHoliday,
                'observations'   => $observations,
            ]);
        });

        if ($tracking === null) {
            return ServiceResult::fail('Ya tienes un viaje en curso. Finalízalo antes de iniciar otro.');
        }

        return ServiceResult::ok(
            data: $tracking,
            message: 'Viaje iniciado.'
        );
    }
}

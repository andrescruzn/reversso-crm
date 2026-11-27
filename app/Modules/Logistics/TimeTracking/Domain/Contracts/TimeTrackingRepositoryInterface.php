<?php

declare(strict_types=1);

namespace App\Modules\Logistics\TimeTracking\Domain\Contracts;

use App\Modules\Logistics\TimeTracking\Infrastructure\Models\TimeTracking;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Contrato del repositorio de Time Tracking.
 *
 * RESPONSABILIDAD:
 * Definir operaciones de acceso a datos para registros de tiempo (viajes).
 */
interface TimeTrackingRepositoryInterface
{

    /**
     * Obtener registro activo (IN_PROGRESS) de un usuario.
     */
    public function findActiveByUserId(int $userId): ?TimeTracking;

    /**
     * Crear nuevo registro de tiempo.
     */
    public function create(array $data): TimeTracking;

    /**
     * Actualizar registro existente.
     */
    public function update(TimeTracking $tracking, array $data): TimeTracking;

    /**
     * Obtener todos los trackings activos con relación de usuario.
     */
    public function getAllActiveWithUsers(?string $search = null): SupportCollection;
}

<?php

declare(strict_types=1);

namespace App\Modules\Logistics\TimeTracking\Infrastructure\Repositories;

use App\Modules\Logistics\TimeTracking\Domain\Contracts\TimeTrackingRepositoryInterface;
use App\Modules\Logistics\TimeTracking\Infrastructure\Models\TimeTracking;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Repositorio de Time Tracking usando Eloquent.
 */
class EloquentTimeTrackingRepository implements TimeTrackingRepositoryInterface
{
    /**
     * Obtener registro activo (IN_PROGRESS) de un usuario.
     * Se asume activo si 'end_time' es nulo.
     */
    public function findActiveByUserId(int $userId): ?TimeTracking
    {
        return TimeTracking::where('user_id', $userId)
            ->whereNull('end_time')
            ->first();
    }

    public function create(array $data): TimeTracking
    {
        return TimeTracking::create($data);
    }

    public function update(TimeTracking $tracking, array $data): TimeTracking
    {
        $tracking->update($data);

        return $tracking->fresh();
    }

    public function getAllActiveWithUsers(?string $search = null): SupportCollection
    {
        $query = TimeTracking::with('user')->whereNull('end_time');

        if ($search) {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('start_time', 'desc')->get();
    }
}

<?php

declare(strict_types=1);

namespace App\Providers;

use App\Modules\Logistics\Attendance\Domain\Contracts\AttendanceRepositoryInterface;
use App\Modules\Logistics\Attendance\Infrastructure\Persistence\EloquentAttendanceRepository;
use App\Modules\Logistics\Presentation\Http\ViewComposers\AdminPendingComposer;
use App\Modules\Logistics\TimeTracking\Domain\Contracts\TimeTrackingRepositoryInterface;
use App\Modules\Logistics\TimeTracking\Infrastructure\Repositories\EloquentTimeTrackingRepository;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/**
 * Service Provider de la aplicación.
 *
 * RESPONSABILIDAD:
 * Registrar bindings de dependencias y middleware.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Registrar servicios.
     */
    public function register(): void
    {
        // =====================================================================
        // BINDINGS DE REPOSITORIOS (SOLID: Inversión de Dependencia)
        // =====================================================================
        $this->app->bind(
            TimeTrackingRepositoryInterface::class,
            EloquentTimeTrackingRepository::class
        );

        // =====================================================================
        // BINDING: AttendanceRepository (para cálculo Colombia)
        // =====================================================================
        $this->app->bind(
            AttendanceRepositoryInterface::class,
            EloquentAttendanceRepository::class
        );
    }

    /**
     * Bootstrap de servicios.
     */
    public function boot(): void
    {
        Paginator::useTailwind();

        // Contadores de pendientes del admin (menú lateral e inicio)
        View::composer(
            ['layouts.crm', 'crm.admin_home'],
            AdminPendingComposer::class
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Presentation\Http\ViewComposers;

use App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance;
use App\Modules\Logistics\TimeTracking\Infrastructure\Models\TimeTracking;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Contadores de pendientes para el admin (menú lateral e inicio).
 * Se calculan una sola vez por request.
 */
final class AdminPendingComposer
{
    /** Horas tras las cuales una jornada abierta se considera "olvidada". */
    public const STALE_HOURS = 12;

    public function compose(View $view): void
    {
        $user = Auth::user();

        if (!$user || !$user->hasRole('Administrador')) {
            $view->with('adminPending', null);

            return;
        }

        $attributes = request()->attributes;

        if (!$attributes->has('admin_pending_counts')) {
            $attributes->set('admin_pending_counts', $this->counts());
        }

        $view->with('adminPending', $attributes->get('admin_pending_counts'));
    }

    private function counts(): array
    {
        return [
            'trips_pending'  => TimeTracking::whereNotNull('end_time')
                ->whereNull('approved_at')
                ->whereNull('approved_by')
                ->count(),
            'trips_edited'   => TimeTracking::whereNotNull('end_time')
                ->whereNull('approved_at')
                ->whereNotNull('edited_at')
                ->count(),
            'shifts_open'    => UserAttendance::whereNull('check_out')->count(),
            'shifts_stale'   => UserAttendance::whereNull('check_out')
                ->where('check_in', '<=', now()->subHours(self::STALE_HOURS))
                ->count(),
        ];
    }
}

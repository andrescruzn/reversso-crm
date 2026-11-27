<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Attendance\Infrastructure\Models;

use App\Modules\Logistics\Attendance\Infrastructure\Observers\UserAttendanceObserver;
use App\Modules\Users\Infrastructure\Models\User;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

#[ObservedBy(UserAttendanceObserver::class)]
class UserAttendance extends Model
{
    use SoftDeletes;

    protected $table = 'user_attendance';

    protected $fillable = [
        'user_id',
        'check_in',
        'check_out',
        'is_holiday',
        'status',
        'is_manual',
        'edited_at',
    ];

    protected $casts = [
        'check_in' => 'datetime',
        'check_out' => 'datetime',
        'is_holiday' => 'boolean',
        'is_manual' => 'boolean',
        'edited_at' => 'datetime',
    ];

    /**
     * Días hacia atrás en los que el conductor puede editar/eliminar sus jornadas.
     */
    public const EDIT_WINDOW_DAYS = 7;

    /**
     * Duración máxima de una jornada registrada o corregida a mano.
     */
    public const MAX_SHIFT_HOURS = 18;

    /**
     * Fecha mínima (inicio de día) que el conductor puede tocar.
     */
    public static function editWindowStart(): Carbon
    {
        return now()->subDays(self::EDIT_WINDOW_DAYS)->startOfDay();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Jornada abierta (sin salida) del conductor, o null. Fuente única para
     * el panel, iniciar viaje y marcar entrada/salida.
     */
    public static function activeFor(int $userId): ?self
    {
        return static::where('user_id', $userId)->whereNull('check_out')->latest('check_in')->first();
    }

    /**
     * ¿El rango [in, out) se cruza con otra jornada del usuario?
     * - Una jornada abierta (sin salida) cuenta como abierta hasta "ahora".
     * - Turnos seguidos (uno termina 12:00, otro empieza 12:00) NO se cruzan.
     */
    public static function overlapsFor(int $userId, \DateTimeInterface $in, \DateTimeInterface $out, ?int $exceptId = null): bool
    {
        return static::where('user_id', $userId)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->where('check_in', '<', $out)
            ->where(fn ($q) => $q->whereNull('check_out')->orWhere('check_out', '>', $in))
            ->exists();
    }

    /**
     * ¿El conductor todavía puede editar esta jornada?
     */
    public function isEditableByDriver(): bool
    {
        return $this->check_out !== null
            && $this->check_in !== null
            && $this->check_in->greaterThanOrEqualTo(self::editWindowStart());
    }
}

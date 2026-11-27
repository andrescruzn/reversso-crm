<?php

declare(strict_types=1);

namespace App\Common\Audit;

use App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance;
use App\Modules\Logistics\TimeTracking\Infrastructure\Models\TimeTracking;
use App\Modules\Users\Infrastructure\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Registro de cambios (solo inserción) sobre jornadas y viajes.
 *
 * Uso:
 *   Audit::record($trip, 'approved');
 *   Audit::record($attendance, 'updated', $old, $attendance->only([...]), 'Motivo');
 */
class Audit extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'audits';

    protected $fillable = [
        'user_id', 'auditable_type', 'auditable_id', 'action', 'reason', 'old_values', 'new_values',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    /** Campos que vale la pena guardar por tipo de registro. */
    public const FIELDS = [
        'attendance' => ['check_in', 'check_out', 'is_holiday', 'status'],
        'trip'       => ['vehicle_plate', 'origin', 'destination', 'start_time', 'end_time',
                         'start_odometer', 'end_odometer', 'is_holiday', 'observations', 'approved_by'],
    ];

    /** Texto para mostrar en pantalla. */
    public const ACTION_LABELS = [
        'created'            => 'Registró manualmente',
        'updated'            => 'Editó',
        'deleted'            => 'Eliminó',
        'approved'           => 'Aprobó',
        'disapproved'        => 'Desaprobó',
        'admin_updated'      => 'Corrigió (admin)',
        'admin_closed'       => 'Cerró la jornada (admin)',
        'admin_deleted'      => 'Anuló (admin)',
        'late_checkout'      => 'Cerró jornada olvidada',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function typeOf(Model $model): string
    {
        return match (true) {
            $model instanceof UserAttendance => 'attendance',
            $model instanceof TimeTracking   => 'trip',
            default                          => class_basename($model),
        };
    }

    /**
     * Valores "auditables" de un modelo, con fechas en formato legible.
     */
    public static function snapshot(Model $model): array
    {
        $fields = self::FIELDS[self::typeOf($model)] ?? array_keys($model->getAttributes());
        $values = [];

        foreach ($fields as $field) {
            $value = $model->getAttribute($field);
            $values[$field] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d H:i:s') : $value;
        }

        return $values;
    }

    public static function record(
        Model $model,
        string $action,
        ?array $old = null,
        ?array $new = null,
        ?string $reason = null
    ): self {
        // Solo guardar los campos que cambiaron (si hay antes y después)
        if ($old !== null && $new !== null) {
            $changed = array_keys(array_filter($new, fn ($v, $k) => ($old[$k] ?? null) != $v, ARRAY_FILTER_USE_BOTH));
            $old = array_intersect_key($old, array_flip($changed));
            $new = array_intersect_key($new, array_flip($changed));
        }

        return self::create([
            'user_id'        => Auth::id(),
            'auditable_type' => self::typeOf($model),
            'auditable_id'   => $model->getKey(),
            'action'         => $action,
            'reason'         => $reason,
            'old_values'     => $old ?: null,
            'new_values'     => $new ?: null,
        ]);
    }

    /**
     * Historial de un registro, más reciente primero.
     */
    public static function historyFor(Model $model): Collection
    {
        return self::with('user')
            ->where('auditable_type', self::typeOf($model))
            ->where('auditable_id', $model->getKey())
            ->orderByDesc('id')
            ->get();
    }

    public function label(): string
    {
        return self::ACTION_LABELS[$this->action] ?? $this->action;
    }
}

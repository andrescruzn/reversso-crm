<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Attendance\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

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
    public static function editWindowStart(): \Illuminate\Support\Carbon
    {
        return now()->subDays(self::EDIT_WINDOW_DAYS)->startOfDay();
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

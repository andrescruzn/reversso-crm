<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Fleet\Infrastructure\Models;

use App\Modules\Users\Infrastructure\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Vehículo del catálogo. Los viajes guardan la placa como texto
 * (time_tracking.vehicle_plate); para iniciar o registrar un viaje la placa
 * debe existir aquí y estar activa.
 */
final class Vehicle extends Model
{
    /**
     * Si el km inicial de un viaje queda más de esto POR DEBAJO del último km
     * del carro, se pide confirmación (casi siempre es un error de tecleo,
     * como 36.636 en vez de 39.636).
     */
    public const ODOMETER_JUMP_KM = 500;

    /** Placas de Colombia: carro ABC123, moto ABC12D, otras 5 a 7 caracteres. */
    public const PLATE_PATTERN = '/^[A-Z0-9]{5,7}$/';

    /** Tipos de vehículo: valor guardado → texto en pantalla. */
    public const TYPES = ['carro' => 'Carro', 'moto' => 'Moto'];

    /** De quién es el vehículo: valor guardado → texto en pantalla. */
    public const OWNERSHIPS = ['empresa' => 'Empresa', 'particular' => 'Particular'];

    protected $table = 'vehicles';

    protected $fillable = ['plate', 'type', 'ownership', 'description', 'initial_odometer', 'is_active', 'created_by'];

    protected $attributes = ['type' => 'carro', 'ownership' => 'empresa'];

    protected $casts = [
        'is_active'        => 'boolean',
        'initial_odometer' => 'integer',
    ];

    /** "nol-000 " → "NOL000": la misma placa se escribe siempre igual. */
    public static function normalizePlate(?string $plate): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $plate)) ?? '';
    }

    public function setPlateAttribute(?string $value): void
    {
        $this->attributes['plate'] = self::normalizePlate($value);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? self::TYPES['carro'];
    }

    public function ownershipLabel(): string
    {
        return self::OWNERSHIPS[$this->ownership] ?? self::OWNERSHIPS['empresa'];
    }

    /** "NOL000 · Carro · Empresa" o "XYZ12D · Moto · Particular · Duster blanca" */
    public function label(): string
    {
        return implode(' · ', array_filter([$this->plate, $this->typeLabel(), $this->ownershipLabel(), $this->description]));
    }
}

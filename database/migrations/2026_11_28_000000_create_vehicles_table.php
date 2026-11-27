<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogo de vehículos (spec specs/2026-11-27-catalogo-vehiculos.md).
 *
 * - Arranca solo con el carro principal de la empresa (NOL000).
 * - Los viajes ya registrados NO se tocan: conservan la placa que tenían.
 * - Un carro nuevo lo agrega el conductor o el admin con su km actual
 *   (`initial_odometer`), que sirve de referencia hasta su primer viaje.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('plate', 10)->unique();
            $table->string('description', 100)->nullable();
            $table->unsignedInteger('initial_odometer')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        DB::table('vehicles')->insert([
            'plate'            => 'NOL000',
            'description'      => 'Carro de la empresa',
            // Sin viajes borrados: uno eliminado tenía 43.192 y no es real
            'initial_odometer' => (int) DB::table('time_tracking')
                ->whereNull('deleted_at')
                ->where('vehicle_plate', 'NOL000')
                ->max('end_odometer'),
            'is_active'        => true,
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};

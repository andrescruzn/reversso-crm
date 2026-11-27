<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Propiedad del vehículo: empresa o particular (informativo, se muestra en
 * la tarjeta del vehículo). Reemplaza el texto libre "Carro de la empresa"
 * que tenía NOL000 en la descripción.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('ownership', 12)->default('empresa')->after('type');
        });

        DB::table('vehicles')->where('description', 'Carro de la empresa')->update([
            'ownership'   => 'empresa',
            'description' => null,
        ]);
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn('ownership');
        });
    }
};

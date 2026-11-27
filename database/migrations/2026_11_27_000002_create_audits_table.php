<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historial de cambios sobre jornadas y viajes: quién, cuándo, qué había
 * antes, qué quedó y por qué. Solo se inserta; nunca se edita ni se borra.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();      // quién hizo el cambio
            $table->string('auditable_type', 30);                    // attendance | trip
            $table->unsignedBigInteger('auditable_id');
            $table->string('action', 40);                            // created, updated, deleted, approved, ...
            $table->text('reason')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['auditable_type', 'auditable_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audits');
    }
};

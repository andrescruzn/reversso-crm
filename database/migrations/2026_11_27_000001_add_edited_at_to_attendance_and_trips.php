<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marca de "Editado" para que el administrador vea qué registros corrigió el conductor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_attendance', function (Blueprint $table) {
            $table->timestamp('edited_at')->nullable()->after('is_manual');
        });

        Schema::table('time_tracking', function (Blueprint $table) {
            $table->timestamp('edited_at')->nullable()->after('approved_at');
        });
    }

    public function down(): void
    {
        Schema::table('user_attendance', function (Blueprint $table) {
            $table->dropColumn('edited_at');
        });

        Schema::table('time_tracking', function (Blueprint $table) {
            $table->dropColumn('edited_at');
        });
    }
};

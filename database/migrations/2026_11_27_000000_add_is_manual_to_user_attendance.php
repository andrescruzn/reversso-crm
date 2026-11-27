<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Marca las jornadas registradas manualmente por el conductor.
 * Solo esas se pueden eliminar desde "Mi Asistencia".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_attendance', function (Blueprint $table) {
            $table->boolean('is_manual')->default(false)->after('status');
        });

        // Backfill: una jornada por check-in normal se crea con check_in = now(),
        // así que created_at ≈ check_in. Las manuales se crean después de la fecha
        // que registran (created_at distinto de check_in por más de 2 minutos).
        // Solo desde que existe el registro manual (commit 9b31ebb, 2026-03-28):
        // lo anterior se cargó por otra vía y no debe quedar borrable por el conductor.
        DB::table('user_attendance')
            ->whereNotNull('check_out')
            ->where('created_at', '>=', '2026-03-28 00:00:00')
            ->select(['id', 'check_in', 'created_at'])
            ->orderBy('id')
            ->chunkById(500, function ($rows) {
                $manualIds = $rows->filter(function ($row) {
                    if (!$row->created_at || !$row->check_in) {
                        return false;
                    }

                    return abs(Carbon::parse($row->created_at)->diffInSeconds(Carbon::parse($row->check_in))) > 120;
                })->pluck('id');

                if ($manualIds->isNotEmpty()) {
                    DB::table('user_attendance')->whereIn('id', $manualIds)->update(['is_manual' => true]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('user_attendance', function (Blueprint $table) {
            $table->dropColumn('is_manual');
        });
    }
};

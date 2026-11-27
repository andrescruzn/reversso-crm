<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Limpieza diaria de filas que nadie borra en la base de datos:
 *  - caché vencido (CACHE_STORE=database guarda todo en la tabla `cache`)
 *  - sesiones inactivas más viejas que la duración de la sesión
 */
final class PruneStorage extends Command
{
    protected $signature = 'maintenance:prune';

    protected $description = 'Borra caché vencido y sesiones viejas de la base de datos';

    public function handle(): int
    {
        $cache = 0;
        $sessions = 0;

        if (Schema::hasTable('cache')) {
            $cache = DB::table('cache')->where('expiration', '<', now()->getTimestamp())->delete();
        }

        if (config('session.driver') === 'database' && Schema::hasTable($table = config('session.table', 'sessions'))) {
            $limit = now()->subMinutes((int) config('session.lifetime', 120))->getTimestamp();
            $sessions = DB::table($table)->where('last_activity', '<', $limit)->delete();
        }

        $this->info("Caché vencido borrado: {$cache}. Sesiones viejas borradas: {$sessions}.");

        return self::SUCCESS;
    }
}

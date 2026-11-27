<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * Respaldo diario de la base de datos (MySQL/MariaDB) comprimido con gzip.
 *
 *   php artisan backup:database            → storage/app/backups/db-YYYY-mm-dd_His.sql.gz
 *   php artisan backup:database --keep=30  → conserva los últimos 30 días
 *
 * La contraseña se pasa en un archivo temporal (--defaults-extra-file) para
 * que no aparezca en la lista de procesos del servidor.
 */
final class BackupDatabase extends Command
{
    protected $signature = 'backup:database {--keep=30 : Días de respaldos a conservar}';

    protected $description = 'Respalda la base de datos en storage/app/backups y borra los respaldos viejos';

    public function handle(): int
    {
        $connection = config('database.default');
        $cfg = config("database.connections.{$connection}");

        if (!in_array($cfg['driver'] ?? '', ['mysql', 'mariadb'], true)) {
            $this->error("El respaldo solo soporta MySQL/MariaDB (conexión actual: {$connection}).");

            return self::FAILURE;
        }

        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir, 0750);

        // Que nadie pueda descargar los respaldos por web aunque cambie el docroot
        if (!File::exists("{$dir}/.htaccess")) {
            File::put("{$dir}/.htaccess", "Require all denied\nDeny from all\n");
        }

        $file = $dir . '/db-' . now()->format('Y-m-d_His') . '.sql.gz';
        $credentials = tempnam(sys_get_temp_dir(), 'rvdb');

        File::put($credentials, sprintf(
            "[client]\nuser=\"%s\"\npassword=\"%s\"\nhost=\"%s\"\nport=%s\n",
            addcslashes((string) $cfg['username'], '"\\'),
            addcslashes((string) $cfg['password'], '"\\'),
            addcslashes((string) $cfg['host'], '"\\'),
            (int) ($cfg['port'] ?? 3306)
        ));
        chmod($credentials, 0600);

        try {
            $process = Process::fromShellCommandline(
                'mysqldump --defaults-extra-file="$CNF" --single-transaction --quick --routines --no-tablespaces "$DB" | gzip -9 > "$OUT"',
                null,
                ['CNF' => $credentials, 'DB' => (string) $cfg['database'], 'OUT' => $file]
            );
            $process->setTimeout(600);
            $process->run();
        } finally {
            @unlink($credentials);
        }

        // Un dump válido comprimido pesa bastante más que unos pocos bytes
        if (!$process->isSuccessful() || !File::exists($file) || File::size($file) < 200) {
            @unlink($file);
            $this->error('Falló el respaldo: ' . trim($process->getErrorOutput()));
            report(new \RuntimeException('backup:database falló: ' . trim($process->getErrorOutput())));

            return self::FAILURE;
        }

        $deleted = $this->pruneOld($dir, (int) $this->option('keep'));

        $this->info(sprintf(
            'Respaldo creado: %s (%s KB). Respaldos viejos borrados: %d.',
            basename($file), number_format(File::size($file) / 1024, 1), $deleted
        ));

        return self::SUCCESS;
    }

    private function pruneOld(string $dir, int $keepDays): int
    {
        $limit = now()->subDays(max(1, $keepDays))->getTimestamp();
        $deleted = 0;

        foreach (File::glob("{$dir}/db-*.sql.gz") as $path) {
            if (File::lastModified($path) < $limit) {
                File::delete($path);
                $deleted++;
            }
        }

        return $deleted;
    }
}

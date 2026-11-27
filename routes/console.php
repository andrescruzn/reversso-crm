<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Tareas programadas
|--------------------------------------------------------------------------
| Requieren UNA tarea cron en Hostinger (hPanel → Avanzado → Cron Jobs),
| cada minuto:
|   /usr/bin/php /home/u503639398/domains/reversso.com.co/public_html/reversso-crm/artisan schedule:run
| Horas en America/Bogota (config/app.php).
*/

// Respaldo de la base de datos todos los días a las 3:00 a. m. (conserva 30 días)
Schedule::command('backup:database --keep=30')
    ->dailyAt('03:00')
    ->withoutOverlapping();

// Limpieza de caché vencido y sesiones viejas
Schedule::command('maintenance:prune')
    ->dailyAt('03:30')
    ->withoutOverlapping();

# 0004 — Respaldos manuales cada lunes, sin cron

- **Fecha:** 2026-11-27 · **Estado:** Vigente

## Contexto

Existen los comandos `backup:database` y `maintenance:prune`. Al configurar crons en hPanel quedaron con `* * * * *`, es decir, se ejecutaban cada minuto.

## Decisión

No usar cron. El respaldo y la limpieza se corren **a mano cada lunes** por SSH:

```bash
php artisan backup:database --keep=90
php artisan maintenance:prune
```

`routes/console.php` no define tareas programadas.

## Consecuencias

- Hay cero riesgo de tareas desbocadas, pero si alguien olvida el lunes, se pierde una semana de respaldo.
- Para automatizar en el futuro: definir los horarios en `routes/console.php` con `Schedule::command(...)` y un **solo** cron en hPanel con `php artisan schedule:run` cada minuto.

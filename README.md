# Reversso CRM

Control de jornadas, viajes y horas extra de los conductores de Reversso (Colombia).

- **Producción:** https://panel.reversso.com.co (Hostinger)
- **Stack:** Laravel 12 · PHP 8.2 · MySQL/MariaDB · Blade + Tailwind CSS 3 (compilado)
- **Roles:** `Administrador` y `Conductor`. Solo hay sesión web; no hay API.

## Qué hace

**Conductor (celular)**
- Marca entrada y salida de la jornada. Si olvida la salida (> 18 h), el sistema le pide la hora real.
- Inicia y termina viajes con placa, origen, destino y kilometraje. También puede registrar viajes y jornadas pasadas.
- Edita sus jornadas de los últimos 7 días, y sus viajes mientras no estén aprobados.

**Administrador**
- Aprueba o desaprueba viajes, uno por uno o por lote. Antes de aprobar ve alertas: sin jornada, se cruza, km no cuadra, placa en uso.
- Corrige, cierra o anula jornadas con un motivo obligatorio.
- Ve el historial de cambios de cada jornada y de cada viaje (tabla `audits`).
- Reporte de asistencia y horas extra, con exportación a CSV.

## Horas extra (`app/Modules/Logistics/Overtime`)

- Es **extra** lo que pase de **8 h en el turno** o del **límite semanal** de la Ley 2101 (47 → 46 → 44 → 42 h), lo que ocurra primero.
- La semana es ISO (lunes a domingo). El turno no se reinicia a medianoche.
- **Nocturno:** 19:00–06:00 desde el 25 dic 2025 (antes 21:00).
- **Festivos de Colombia:** se calculan solos (`ColombianHolidays`). Domingos y festivos también generan extra.
- La configuración está en `config/overtime.php`.
- Tests: `tests/Unit/OvertimeCalculatorServiceTest.php`.

## Desarrollo local

```bash
composer install
cp .env.example .env && php artisan key:generate   # ajustar DB_*
php artisan migrate --seed                          # usuarios de prueba: database/seeders/AdminUserSeeder.php
php artisan serve
php artisan test
```

### Estilos (Tailwind)

Los estilos se compilan a `public/css/crm.css`, y **ese archivo se sube a git** porque el servidor no compila. Después de agregar o cambiar clases en las vistas:

```bash
npm run build:css
```

No uses el CDN de Tailwind: la app se veía rota en redes WiFi lentas o filtradas.

## Despliegue (Hostinger)

1. Corre `php artisan test` y `npm run build:css` si cambiaron vistas.
2. Haz commit y `git push` a `main`.
3. Por SSH en el servidor:
   ```bash
   cd ~/domains/reversso.com.co/public_html/reversso-crm
   git pull origin main
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan optimize:clear
   ```

`.env` de producción: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `SESSION_LIFETIME=720`, `LOG_STACK=daily`, `LOG_LEVEL=warning`.

## Respaldos y limpieza (manual, cada lunes)

**No hay cron activo**: el respaldo y la limpieza se corren **a mano cada lunes** por SSH.

```bash
cd ~/domains/reversso.com.co/public_html/reversso-crm
php artisan backup:database --keep=90   # respaldo en storage/app/backups, conserva ~12 semanas
php artisan maintenance:prune           # borra caché vencido y sesiones viejas
```

Si en el futuro se quiere automatizar, `routes/console.php` ya tiene los horarios. Basta con **un** cron en hPanel (Avanzado → Cron Jobs) con `* * * * *`:
`/usr/bin/php /home/u503639398/domains/reversso.com.co/public_html/reversso-crm/artisan schedule:run`.
**No** pongas los comandos de respaldo directos con `* * * * *`: correrían cada minuto.

**Restaurar un respaldo:**

```bash
gunzip -c storage/app/backups/db-AAAA-MM-DD_HHMMSS.sql.gz | mysql -u USUARIO -p BASE
```

## Calidad

- GitHub Actions (`.github/workflows/tests.yml`) corre los tests y `composer audit` en cada push.
- `composer.json` fija la plataforma en PHP 8.2.36 (la del servidor), así `composer update` no instala versiones incompatibles.

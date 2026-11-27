# Configuración de Reversso CRM

Referencia única de cómo está configurado el sistema: entornos, producción, despliegue, valores de negocio y herramientas.
Actualizado: **2026-11-27**.

> **Sin secretos en este archivo.** Contraseñas, tokens, `APP_KEY`, credenciales de base de datos e IP del servidor viven en el `.env` del servidor y en hPanel. Nunca se copian aquí ni en git.

---

## 1. Entornos

| | Local (desarrollo) | Producción |
|---|---|---|
| URL | http://127.0.0.1:8000 | https://panel.reversso.com.co |
| PHP | 8.4 (MAMP: `/Applications/MAMP/bin/php/php8.4.17/bin/php`) | **8.2.36** (Hostinger) |
| Base de datos | MySQL de MAMP | MariaDB de Hostinger |
| Arranque | `php artisan serve --host=127.0.0.1 --port=8000` | Apache de Hostinger |
| Usuarios de prueba | `database/seeders/AdminUserSeeder.php` (1 admin y 3 conductores) | Reales: admin y Jefferson Rubiano (conductor) |

- `composer.json` fija la plataforma en **PHP 8.2.36**, así `composer update` en local no instala paquetes que el servidor no soporta.
- **Extensiones PHP necesarias** (ya están en el servidor): `ctype dom fileinfo gd iconv libxml mbstring simplexml xml xmlreader xmlwriter zip zlib`. PhpSpreadsheet, que genera el Excel, usa `gd`, `zip` y `xml*`.

## 2. Producción

### Ruta y estructura
- Proyecto en `~/domains/reversso.com.co/public_html/reversso-crm`.
- El `.htaccess` de la raíz (no versionado, **necesario**) reescribe hacia `public/`. Bloquea `.env` y `storage/`, que responden 403.
- `public/default.php` es un archivo de Hostinger, inofensivo.

### `.env` de producción (valores no secretos)

| Clave | Valor | Por qué |
|---|---|---|
| `APP_ENV` | `production` | |
| `APP_DEBUG` | `false` | No mostrar errores internos a los usuarios |
| `APP_LOCALE` | `es` | |
| `SESSION_DRIVER` | `database` | |
| `SESSION_LIFETIME` | `720` | 12 h: un turno completo sin que se cierre la sesión |
| `SESSION_SECURE_COOKIE` | `true` | Solo HTTPS |
| `CACHE_STORE` | `database` | El caché de horas extra usa versión por usuario (`Cache::put`, no `increment`) |
| `LOG_CHANNEL` / `LOG_STACK` | `stack` / `daily` | Un archivo por día |
| `LOG_DAILY_DAYS` | `14` | |
| `LOG_LEVEL` | `warning` | |

Hay copias del `.env` anterior en el servidor (`.env.bak-20261127*`).

### Tareas programadas
**No hay cron** (decisión del 2026-11-27): el respaldo y la limpieza se corren a mano cada lunes. Ver [README de operación](README.md).

## 3. Acceso

- **SSH:** con la llave `deploy-reversso-panel`, registrada en hPanel → Avanzado → Acceso SSH. El host, el puerto y el usuario se consultan ahí mismo.
- **GitHub:** repositorio `andrescruzn/reversso-crm`. El remoto usa `https://andrescruzn@github.com/...` con un **token clásico** de permisos `repo` **y** `workflow`. Sin `workflow`, GitHub rechaza cualquier push que toque `.github/workflows`.
- **Usuarios de la app:** se crean desde "Usuarios" (solo admin). El login permite **5 intentos por minuto** por correo + IP.

## 4. Despliegue

```bash
# En local
php artisan test && vendor/bin/pint --test
npm run build:css            # si cambiaron clases en vistas; se commitea public/css/crm.css
git push origin main

# En el servidor (SSH)
cd ~/domains/reversso.com.co/public_html/reversso-crm
php artisan backup:database --keep=90                 # SIEMPRE antes de migrar
git pull origin main
composer install --no-dev --optimize-autoloader       # si cambió composer.lock
php artisan migrate --force                           # si hay migraciones nuevas
php artisan optimize:clear
```

**Después de desplegar:**
- Abrir Logística, Asistencia y Vehículos como admin, y la bitácora como conductor.
- Revisar `storage/logs/` (laravel-AAAA-MM-DD.log).

### Migraciones aplicadas en producción (2026-11-27)

| Migración | Qué hizo |
|---|---|
| `2026_11_27_000000_add_is_manual_to_user_attendance` | Marca las jornadas registradas a mano (24 marcadas al aplicar) |
| `2026_11_27_000001_add_edited_at_to_attendance_and_trips` | Marca "Editada" |
| `2026_11_27_000002_create_audits_table` | Historial de cambios |
| `2026_11_28_000000_create_vehicles_table` | Catálogo de vehículos con `NOL000` (km de referencia 39.902) |
| `2026_11_28_000001_add_type_to_vehicles` | Carro / Moto |
| `2026_11_28_000002_add_ownership_to_vehicles` | Empresa / Particular |

Las tablas `user_attendance_bak_20261127` y `time_tracking_bak_20261127` son respaldos de antes de los cambios de ese día.

> Las migraciones que cargan datos deben ignorar registros borrados (`whereNull('deleted_at')`). Un viaje borrado con 43.192 km dejó mal el km de referencia de `NOL000`, y hubo que corregirlo a mano.

## 5. Reglas de negocio configurables

### Horas extra: `config/overtime.php`

| Clave | Valor | Significado |
|---|---|---|
| `shift_limit_hours` | `8` | Extra lo que pase de 8 h en el turno… |
| `weekly_limits` | 47 h (desde 15/07/2023) · 46 h (desde 15/07/2024) · 44 h (desde 15/07/2025) · 42 h (desde 15/07/2026) | …o del límite semanal de la Ley 2101, lo que ocurra primero. Semana de lunes a domingo |
| `night` | 19:00–06:00 desde 25/12/2025 (antes 21:00), recargo 35 % | Jornada nocturna |
| `holiday_surcharge_steps` | 80 % (01/07/2025) · 90 % (01/07/2026) · 100 % (01/07/2027) | Recargo dominical/festivo |
| `overtime_surcharges` | Diurna 25 % · Nocturna 75 % · Dominical diurna 100 % · Dominical nocturna 150 % | |

Los festivos de Colombia se calculan solos (`Overtime/Domain/ValueObjects/ColombianHolidays.php`). Cambiar estos valores modifica todos los reportes, incluidos los de meses anteriores. El CRM es **informativo**: contabilidad valida y corrige el Excel.

### Constantes del código

| Constante | Valor | Dónde | Para qué |
|---|---|---|---|
| `UserAttendance::EDIT_WINDOW_DAYS` | 7 | Jornadas | Días hacia atrás que el conductor puede registrar o corregir |
| `UserAttendance::MAX_SHIFT_HOURS` | 18 | Jornadas | Duración máxima; si la jornada lleva más abierta, se pide la hora real de salida |
| `AdminPendingComposer::STALE_HOURS` | 12 | Menú del admin | Jornada abierta "sospechosa" (contador rojo y "Abierta hace X h") |
| `Vehicle::ODOMETER_JUMP_KM` | 500 | Vehículos | Km inicial más bajo que el último por más de esto → pide "Confirmo el kilometraje" |
| `Vehicle::PLATE_PATTERN` | 5 a 7 letras o números | Vehículos | Placa válida (se guarda en mayúsculas, sin espacios ni guiones) |
| `Vehicle::TYPES` | Carro, Moto | Vehículos | |
| `Vehicle::OWNERSHIPS` | Empresa, Particular | Vehículos | |
| `TripAlertService::TOLERANCE_MINUTES` | 15 | Alertas de viajes | Margen para "Sin jornada" y "Se cruza" |

## 6. Herramientas

| Herramienta | Configuración | Uso |
|---|---|---|
| **Tailwind CSS 3** | `tailwind.config.cjs`; el color `reversso` = `#E8960C` está en el tema | `npm run build:css` → `public/css/crm.css` (se commitea: el servidor no compila) |
| **Laravel Pint** | `pint.json` (preset laravel, respetando `=>` alineados, `!$x`, `'a' . $b`) | `vendor/bin/pint` antes de commitear |
| **GitHub Actions** | `.github/workflows/tests.yml` | En cada push: Pint, tests (SQLite en memoria) y `composer audit` |
| **PhpSpreadsheet 3.10** | `composer.json` | Excel para contabilidad (`Reports/Infrastructure/PayrollWorkbook.php`) |
| **Claude Code** | `CLAUDE.md`, `.claude/skills/`, `.claude/commands/`, hook `require-work-branch.py` | El hook bloquea editar en `main` |

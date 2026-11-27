# Reversso CRM

## Stack
- **Laravel 12** con estructura DDD modular (`app/Modules/`)
- **PHP 8.2+**
- Solo sesión web (la API JWT se eliminó el 2026-11-27: permitía registrarse como admin)
- Tailwind CSS v3 compilado localmente → `public/css/crm.css` (config en `tailwind.config.cjs`). **NO** usar el Play CDN: fallaba en redes WiFi lentas/filtradas
- Base de datos: MySQL

## Arquitectura

### Estructura Modular
```
app/Modules/
├── Users/                          # Gestión de usuarios y autenticación
│   ├── Application/                # Actions, DTOs, Services
│   ├── Infrastructure/             # Modelos
│   └── Presentation/Http/Controllers/
│       ├── AuthController.php      # Login web (session)
│       ├── UserController.php      # CRUD usuarios (admin)
│       └── ProfileController.php   # Perfil (todos los roles)
│
└── Logistics/                      # Logística y control de conductores
    ├── TimeTracking/               # Viajes (modelo: TimeTracking, tabla: time_tracking)
    ├── Attendance/                  # Asistencia (modelo: UserAttendance, tabla: user_attendance)
    ├── Overtime/                   # Horas extra (OvertimeCalculatorService)
    └── Fleet/                      # Vehículos (tabla vehicles) + VehicleOdometerService (último km, salto de km)
```

### Patrones
- **Repository Pattern**: interfaces en `Domain/`, implementaciones en `Infrastructure/`, bindings en `AppServiceProvider`
- **ServiceResult**: retorna `ServiceResult::ok($data)` o `ServiceResult::fail('mensaje')` en vez de excepciones
- **Error Bags**: `startTrip`/`endTrip` para validación modal-specific

## Convenciones

### Roles
| DB `name` | DB `display_name` | Uso en UI |
|-----------|-------------------|-----------|
| admin | Administrador | Panel completo |
| conductor | Conductor | Panel conductor |

- Middleware verifica AMBOS `name` y `display_name` case-insensitively

### UI / Tailwind
- Color marca: `#E8960C` → color de Tailwind `reversso` en `tailwind.config.cjs` (sirven `bg-`, `text-`, `border-`, `focus:ring-`, `peer-checked:`… `-reversso`). Antes solo existían 4 clases a mano y las variantes no funcionaban
- Palette `orange` está override completo en `tailwind.config.cjs` (aplica a layout y login)
- **Después de agregar clases nuevas en vistas: `npm run build:css` y commitear `public/css/crm.css`** (el servidor no compila)
- Sidebar: `bg-gray-950`, links activos con `bg-reversso`
- Mobile: `hidden md:block` para tabla desktop + `md:hidden` para cards mobile

### Modelo User
- Cast `'password' => 'hashed'` → **NUNCA** usar `Hash::make()` encima
- `assignRole()` es custom (usa `syncWithoutDetaching`)
- Campo `is_active` → siempre cast a bool

## Archivos Clave
| Archivo | Qué hace |
|---------|----------|
| `bootstrap/app.php` | Middleware (`active`, `role`) + handler del 419 (sesión vencida) |
| `routes/web.php` | Todas las rutas web |
| `resources/views/layouts/crm.blade.php` | Layout principal, sidebar, session expiration JS |
| `resources/views/auth/login.blade.php` | Login standalone (tiene su propio Tailwind config) |
| `config/overtime.php` | Límites semanales, horas nocturnas, recargos (ley colombiana) |

## Base de Datos

### Tablas principales
- `users` — usuarios con `is_active`, roles via pivot `role_user`
- `roles` — admin/conductor
- `time_tracking` — viajes (origin, destination, vehicle_plate, odometers, approval)
- `user_attendance` — check-in/check-out, índice compuesto `(user_id, check_in, check_out)`
- `vehicles` — catálogo de placas (`type` carro/moto, `ownership` empresa/particular). El viaje guarda la placa como texto, y debe estar activa en el catálogo para iniciar o registrar un viaje (al editar se acepta la placa que ya tenía)

### Sistema de Aprobación (time_tracking)
| Estado | `approved_by` | `approved_at` |
|--------|--------------|---------------|
| Pendiente | `NULL` | `NULL` |
| Aprobado | `> 0` (admin ID) | timestamp |
| Desaprobado | `0` | `NULL` |

## Performance
- `OvertimeCalculatorService`: algoritmo segment-based (no minuto a minuto)
- Cache: `Cache::remember()` con 10 min TTL, key con prefijo `overtime_v2` y versión por usuario
- Cache se invalida solo vía `UserAttendanceObserver`

## Tests
```bash
php artisan test
```
- 140 tests (SQLite en memoria). CI: `.github/workflows/tests.yml` (Pint + tests + composer audit en cada push)
- Formato: `vendor/bin/pint` antes de commitear. `pint.json` respeta el estilo del proyecto (`=>` alineados, `!$x`, `'a' . $b`)
- Archivos: AuthTest, UserManagementTest, RoleMiddlewareTest, AttendanceTest, TimeTrackingTest, ProfileTest, ExampleTest

## Tareas programadas
- Comandos: `backup:database` (respaldo en `storage/app/backups`) y `maintenance:prune`. No están programados (`routes/console.php` vacío)
- **Sin cron (decisión del usuario 2026-11-27)**: los corre a mano cada lunes (`backup:database --keep=90`, `maintenance:prune`)

## Historial y caché
- Todo cambio a jornadas/viajes se registra con `App\Common\Audit\Audit::record()` (tabla `audits`, con motivo en correcciones del admin)
- El caché de horas extra se invalida solo vía `UserAttendanceObserver` (no llamar `clearCacheForUser` a mano)

## Deploy
- Repositorio en GitHub
- Hosting en Hostinger (deploy via SSH + `git pull origin main`)
- Antes de migrar en producción: `php artisan backup:database --keep=90`. Después: `php artisan optimize:clear`. Si cambió `composer.lock`: `composer install --no-dev --optimize-autoloader`
- Si cambiaron vistas: correr `npm run build:css` ANTES de commitear/desplegar
- **Configuración completa** (entornos, `.env` de prod, acceso, migraciones, reglas y constantes): `docs/operacion/configuracion.md`. Al cambiar una configuración, actualizar ese documento en el mismo commit

## Cómo trabajar (skills en `.claude/skills/` — leer solo cuando la tarea lo pida)

| Skill | Cuándo |
|---|---|
| `git-flow` | Antes de editar (rama desde `main`), commits, merge `--no-ff`, push (solo con confirmación) |
| `architecture-principles` | Diseñar o mover lógica: SOLID, DRY, Screaming Architecture |
| `code-organization` | Decidir en qué capa/carpeta va algo y sus dependencias |
| `design-patterns` | Repository, ServiceResult, Action, Observer, View Composer, Audit |
| `specs-requerimientos` | Funcionalidad nueva o cambio de regla de negocio → spec en `specs/` antes del código |
| `revision-solid-dry` | Antes de cerrar una rama |
| `documentation-standards` | Comentarios y resumen obligatorio al cerrar una tarea |

- Hook `require-work-branch.py` bloquea editar en `main` (escape: `CLAUDE_ALLOW_DIRECT=1`, solo si el usuario lo pide).
- Documentos: `specs/` (requerimientos), `docs/decisiones/` (ADR), `docs/arquitectura/`, `docs/guias/`, `docs/operacion/`.

## Gotchas
- Campo login "remember" debe llamarse `remember` (no `remember-me`) para Laravel
- Export CSV debe usar `OvertimeCalculatorService` para horas exactas (no `diffInMinutes` raw)
- Todas las clases `orange-*` de Tailwind están override en `tailwind.config.cjs`

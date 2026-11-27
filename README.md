# Reversso CRM

Control de jornadas, viajes y horas extra de los conductores de Reversso (Colombia).

- **Producción:** https://panel.reversso.com.co (Hostinger)
- **Stack:** Laravel 12 · PHP 8.2 · MySQL/MariaDB · Blade + Tailwind CSS 3 (compilado)
- **Roles:** `Administrador` y `Conductor`. Solo hay sesión web; no hay API.

## Qué hace

**Conductor (celular)**
- Marca entrada y salida de la jornada. Si olvida la salida (> 18 h), el sistema le pide la hora real.
- Inicia y termina viajes eligiendo el vehículo en tarjetas (placa, carro o moto, empresa o particular). El km inicial se llena con el último km del carro y, si escribe uno más de 500 km por debajo, se le pide confirmarlo. Si el carro no está, lo agrega con su placa y km actual.
- También puede registrar viajes y jornadas pasadas.
- Edita sus jornadas de los últimos 7 días, y sus viajes mientras no estén aprobados.

**Administrador**
- Aprueba o desaprueba viajes, uno por uno o por lote. Antes de aprobar ve alertas: sin jornada, se cruza, km no cuadra, placa en uso.
- Corrige, cierra o anula jornadas con un motivo obligatorio.
- Ve el historial de cambios de cada jornada y de cada viaje (tabla `audits`).
- Reporte de asistencia y horas extra. **"Excel para contabilidad"**: resumen por conductor, detalle por jornada con las 8 categorías de nómina y notas del cálculo (también CSV).
- Catálogo de **Vehículos**: último km, uso del mes, tipo, empresa/particular, activar o desactivar.

El CRM es **informativo**: contabilidad valida y corrige las horas en el Excel.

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

1. Corre `php artisan test`, `vendor/bin/pint --test` y `npm run build:css` si cambiaron vistas.
2. Haz commit y `git push` a `main`.
3. Por SSH en el servidor:
   ```bash
   cd ~/domains/reversso.com.co/public_html/reversso-crm
   php artisan backup:database --keep=90                 # SIEMPRE antes de migrar
   git pull origin main
   composer install --no-dev --optimize-autoloader       # si cambió composer.lock
   php artisan migrate --force
   php artisan optimize:clear
   ```

**Toda la configuración** (`.env` de producción, acceso, migraciones aplicadas, reglas de negocio y constantes, herramientas) está en [`docs/operacion/configuracion.md`](docs/operacion/configuracion.md).

## Respaldos y limpieza (manual, cada lunes)

**No hay cron activo**: el respaldo y la limpieza se corren **a mano cada lunes** por SSH.

```bash
cd ~/domains/reversso.com.co/public_html/reversso-crm
php artisan backup:database --keep=90   # respaldo en storage/app/backups, conserva ~12 semanas
php artisan maintenance:prune           # borra caché vencido y sesiones viejas
```

Si en el futuro se quiere automatizar, agregar los horarios en `routes/console.php` (`Schedule::command(...)->dailyAt(...)`) y **un** cron en hPanel con `* * * * *` que corra `php artisan schedule:run`. **No** pongas los comandos de respaldo directos con `* * * * *`: correrían cada minuto.

**Restaurar un respaldo:**

```bash
gunzip -c storage/app/backups/db-AAAA-MM-DD_HHMMSS.sql.gz | mysql -u USUARIO -p BASE
```

## Calidad

- GitHub Actions (`.github/workflows/tests.yml`) corre los tests y `composer audit` en cada push.
- `composer.json` fija la plataforma en PHP 8.2.36 (la del servidor), así `composer update` no instala versiones incompatibles.

## Cómo trabajamos

### Principios

Código organizado por módulos de negocio (`app/Modules`) con **SOLID** y **DRY**: cada clase tiene una sola responsabilidad y cada regla de negocio vive en un solo lugar (constantes del modelo, `config/`, `app/Common`). Detalle y ejemplos en `.claude/skills/architecture-principles` y `code-organization`.

### Flujo de un cambio

1. **Spec** (si cambia el comportamiento): copiar `specs/_plantilla.md`, llenarla y aprobarla.
2. **Rama** desde `main` — nunca se edita `main` directo:
   ```bash
   git checkout main && git pull
   git checkout -b feature/<slug>     # o hotfix/<slug> si es urgente en producción
   ```
3. **Código + tests.** Commits pequeños con formato `tipo(ámbito): descripción` (`feat`, `fix`, `refactor`, `test`, `docs`, `chore`).
4. **Antes de cerrar:**
   ```bash
   php artisan test
   npm run build:css                  # si cambiaron clases en vistas
   ```
   y la lista de `.claude/skills/revision-solid-dry`.
5. **Integrar** a `main` con merge explícito y borrar la rama:
   ```bash
   git checkout main
   git merge --no-ff feature/<slug>
   git branch -d feature/<slug>
   ```
6. **Subir a GitHub:** `git push origin main`. Requiere un token de GitHub con permisos `repo` y `workflow`. El CI corre los tests y `composer audit`.
7. **Desplegar** en Hostinger (sección *Despliegue* arriba) si hay que publicar.

### Dónde va cada cosa

| Qué | Dónde |
|---|---|
| Requerimientos (qué se construye y cómo se valida) | `specs/` |
| Decisiones técnicas (por qué es así) | `docs/decisiones/` |
| Cómo está armado el sistema | `docs/arquitectura/` |
| Cómo hacer una tarea | `docs/guias/` |
| Producción: respaldos, incidentes | `docs/operacion/` |
| Reglas para Claude Code | `CLAUDE.md`, `.claude/skills/`, `.claude/commands/` |

**Nunca** subir a git: `.env`, contraseñas, tokens, respaldos (`storage/app/backups`).

### Claude Code

- `CLAUDE.md`: reglas del proyecto.
- `.claude/skills/`: `architecture-principles`, `code-organization`, `design-patterns`, `git-flow`, `specs-requerimientos`, `revision-solid-dry`, `documentation-standards`.
- `.claude/commands/`: `/deploy`, `/test`, `/new-module`, `/db-check`, `/debug-overtime`, `/clear-cache`, `/update-memory`.
- Hook `.claude/hooks/require-work-branch.py`: bloquea editar archivos estando en `main`. Para saltarlo, solo si se pide explícitamente: `CLAUDE_ALLOW_DIRECT=1`.

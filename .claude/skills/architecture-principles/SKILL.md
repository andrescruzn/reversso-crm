---
name: architecture-principles
description: Principios SOLID, DRY, SRP y Screaming Architecture aplicados a Reversso CRM (Laravel 12, módulos DDD). Usar al diseñar un módulo, crear clases nuevas, mover lógica entre capas o revisar si un cambio respeta la arquitectura.
allowed-tools: [Read, Glob, Grep]
metadata:
  version: "1.0.0"
  last_updated: "2026-11-27"
  origen: "adaptado de novocare-psp-backend/.claude/skills/architecture-principles"
---

# Principios de arquitectura

El código de Reversso se organiza por **lo que hace el negocio** (jornadas, viajes, horas extra, usuarios),
no por la tecnología. Cada pieza tiene una sola razón para cambiar y cada regla de negocio vive en un solo lugar.

## SOLID — con ejemplos del proyecto

| Principio | Qué exige | Así se ve en Reversso |
|---|---|---|
| **S** — Responsabilidad única | Una clase, una razón para cambiar | `OvertimeCalculatorService` solo calcula; `Audit::record()` solo registra; los controladores validan y delegan |
| **O** — Abierto/cerrado | Extender sin modificar | Un nuevo límite semanal de la Ley 2101 se agrega en `config/overtime.php` (`weekly_limits`), sin tocar el calculador |
| **L** — Sustitución de Liskov | Una implementación cumple el contrato completo | Un repositorio Eloquent devuelve exactamente lo que promete su interfaz en `Domain/Contracts`, sin excepciones nuevas ni `null` sorpresa |
| **I** — Segregación de interfaces | Interfaces pequeñas, nadie depende de métodos que no usa | Los métodos de repositorio sin uso se borraron; no crear interfaces "por si acaso" |
| **D** — Inversión de dependencias | Depender de contratos, no de implementaciones | Los services reciben `TimeTrackingRepositoryInterface` / `AttendanceRepositoryInterface` por inyección; el binding vive en `AppServiceProvider`. Nunca `new EloquentTimeTrackingRepository()` |

## DRY — una regla, un lugar

- **Antes de crear un helper, buscar** en `app/Common/` (`Support/Csv`, `Support/DateInput`, `Audit/Audit`, `Services/ServiceResult`) y en el modelo del dominio.
- Las reglas de negocio son **constantes o métodos del modelo**, no números sueltos:
  `UserAttendance::EDIT_WINDOW_DAYS`, `UserAttendance::MAX_SHIFT_HOURS`, `UserAttendance::overlapsFor()`,
  `TimeTracking::isEditableByDriver()`. Las vistas y los controladores las **leen**, no las repiten.
- Datos compartidos por varias vistas → View Composer (`AdminPendingComposer`), no la misma consulta en cada controlador.
- Duplicar **conocimiento** es el problema; dos líneas parecidas que cambian por razones distintas **no** son duplicación.
- Regla de tres: la primera vez se escribe, la segunda se anota, la tercera se extrae.

## Screaming Architecture

- `app/Modules/Logistics/Attendance`, `.../TimeTracking`, `.../Overtime`, `app/Modules/Users`: la carpeta dice qué hace el sistema.
- Nada de carpetas `Helpers/` o `Utils/` "cajón de sastre". Si algo es transversal va a `app/Common/<Concepto>/`.

## Lo que NO se hace

- Abstraer con un solo uso (interfaces, factories o estrategias sin una segunda implementación real).
- Lógica de negocio en vistas Blade, rutas o migraciones.
- Clases "Manager"/"Helper" multipropósito.
- Dejar código muerto "por si acaso": git lo guarda.

Para la revisión antes de cerrar una rama, usar el skill `revision-solid-dry`.

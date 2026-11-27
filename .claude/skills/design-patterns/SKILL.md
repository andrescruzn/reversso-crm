---
name: design-patterns
description: Patrones que usa Reversso CRM (Repository, ServiceResult, Action, Value Object, Observer, View Composer, Audit) con cuándo usarlos y cuándo no. Usar al implementar services, repositorios, observers o cualquier patrón estructural; todo patrón nuevo exige justificación explícita.
allowed-tools: [Read, Glob, Grep]
metadata:
  version: "1.0.0"
  last_updated: "2026-11-27"
  origen: "adaptado de novocare-psp-backend/.claude/skills/design-patterns"
---

# Patrones de diseño

Un patrón se usa **solo si resuelve un problema real**, y al usarlo se dice cuál es y por qué.

| Patrón | Dónde está | Úsalo cuando | No lo uses cuando |
|---|---|---|---|
| **Repository** | `TimeTracking` y `Attendance`: interfaz en `Domain/Contracts`, Eloquent en `Infrastructure`, binding en `AppServiceProvider` | La consulta es reutilizable o se quiere aislar Eloquent del caso de uso | Es una consulta única y simple dentro de un service: Eloquent directo está bien |
| **ServiceResult** | `app/Common/Services/ServiceResult.php` | Un service puede fallar por una regla de negocio (`ok($data)` / `fail('mensaje')`) | Errores de programación: esos sí son excepciones |
| **Action** | `TimeTracking/Application/Actions` (`StartTrackingAction`, `EndTrackingAction`) | Un caso de uso con un solo método público, reutilizable desde varios controladores | Envoltorios de una línea sobre un modelo |
| **Value Object** | `Overtime/Domain/ValueObjects/ColombianHolidays.php` | Un concepto del dominio con reglas propias e inmutable (festivos, límites) | Un simple array de configuración |
| **Observer** | `UserAttendanceObserver` (`#[ObservedBy]` en el modelo) | Un efecto que debe ocurrir **siempre** al guardar/borrar (invalidar caché de horas extra) | Lógica que depende del contexto de quién hizo el cambio |
| **View Composer** | `AdminPendingComposer` | Varias vistas necesitan el mismo dato (badges de pendientes) | Un dato de una sola vista |
| **Audit** | `Audit::record()` + tabla `audits` | Cualquier cambio a jornadas o viajes, con motivo si lo hace el admin | — es obligatorio para esos modelos |

## Reglas

- **No** llamar `clearCacheForUser()` a mano: lo hace el observer.
- Transacciones con `DB::transaction` + `lockForUpdate()` cuando dos peticiones pueden crear el mismo registro (doble toque).
- Un patrón nuevo (Strategy, Factory, Pipeline…) se propone primero con el problema que resuelve; si hay una sola implementación, todavía no hace falta.

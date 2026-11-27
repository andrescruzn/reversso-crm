---
name: code-organization
description: Dónde va cada archivo en Reversso CRM, dirección de dependencias entre capas DDD (Domain, Application, Infrastructure, Presentation), código compartido en app/Common y convenciones de PHP. Usar al crear o mover clases, definir imports o decidir en qué capa va una lógica.
allowed-tools: [Read, Glob, Grep]
metadata:
  version: "1.0.0"
  last_updated: "2026-11-27"
  origen: "adaptado de novocare-psp-backend/.claude/skills/code-organization"
---

# Organización del código

## Capas de un módulo (`app/Modules/<Modulo>/<Subdominio>/`)

| Capa | Contiene | Ejemplo real |
|---|---|---|
| `Domain/` | Contratos (interfaces), Value Objects, reglas puras | `Overtime/Domain/ValueObjects/ColombianHolidays.php`, `TimeTracking/Domain/Contracts/TimeTrackingRepositoryInterface.php` |
| `Application/` | Services y Actions que orquestan un caso de uso | `Overtime/Application/Services/OvertimeCalculatorService.php`, `TimeTracking/.../TripAlertService.php` |
| `Infrastructure/` | Modelos Eloquent, repositorios (`Persistence/` o `Repositories/`), observers | `Attendance/Infrastructure/Observers/UserAttendanceObserver.php` |
| `Presentation/` | Controladores HTTP, Form Requests, View Composers | `Logistics/Presentation/Http/Controllers/*` |

## Dirección de dependencias (única)

```
Presentation → Application → Domain
                    ↓
              Infrastructure → Domain
```

- `Domain` no importa nada de Laravel HTTP, ni de otras capas.
- `Application` depende de **contratos** de `Domain`, no de clases Eloquent concretas cuando existe interfaz.
- ❌ Nunca importar un controlador desde un service, ni un service de `Presentation`.
- ❌ Nunca dependencias circulares entre módulos (`Users` ↔ `Logistics`). Si dos módulos necesitan lo mismo, va a `app/Common/`.

## Código compartido (`app/Common/`)

| Carpeta | Para qué |
|---|---|
| `Audit/` | Historial de cambios (`Audit::record()`) |
| `Services/ServiceResult.php` | Resultado ok/fail de los services |
| `Support/` | Utilidades sin estado (`Csv::safe`, `DateInput`) |
| `Http/Middleware`, `Http/Responses` | Infraestructura HTTP transversal |
| `Enums/` | Enumeraciones compartidas (`UserRole`, `TrackingStatus`) |

Antes de crear algo aquí, revisar que no exista (búsqueda razonable por nombre y carpeta, no exhaustiva).

## Separación de presentación

- Los services devuelven **datos crudos** (segundos, Carbon, ints). Formatear horas, etiquetas o colores va en la vista o en un helper de presentación.
- Los controladores no calculan: validan, llaman al service y deciden la respuesta (vista, redirect, toast).
- Las vistas no consultan la BD (`@php(DB::...)` prohibido). Datos compartidos → View Composer.

## Convenciones PHP

- `declare(strict_types=1);` y `final class` por defecto.
- Tipos de retorno siempre declarados (`View|RedirectResponse` cuando aplica).
- Nombres en inglés para código; textos de UI y comentarios en español.
- Rutas en `routes/web.php` dentro del grupo `auth` + `active` y el middleware de rol que corresponda.
- Para crear un módulo desde cero: comando `/new-module`.

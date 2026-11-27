---
name: specs-requerimientos
description: Desarrollo guiado por specs en Reversso CRM — todo cambio de comportamiento empieza con un archivo en specs/ (problema, reglas, criterios de aceptación) antes del código. Usar cuando el usuario pide una funcionalidad nueva, cambia una regla de negocio (horas extra, jornadas, viajes, aprobaciones) o reporta un problema que requiere decidir cómo debe funcionar.
allowed-tools: [Read, Write, Edit, Glob]
metadata:
  version: "1.0.0"
  last_updated: "2026-11-27"
---

# Specs de requerimientos

Una spec deja por escrito **qué** se va a construir y **cómo se sabe que quedó bien**, antes de escribir código.
Evita rehacer trabajo y deja la decisión del negocio registrada (por ejemplo, la regla de horas extra que valida contabilidad).

## Cuándo hace falta

| Sí | No |
|---|---|
| Funcionalidad nueva | Arreglo de un error evidente (el comportamiento correcto ya está claro) |
| Cambio en una regla de negocio o cálculo | Ajuste visual menor |
| Algo que afecta nómina, permisos o datos históricos | Refactor sin cambio de comportamiento |

## Flujo

1. Copiar `specs/_plantilla.md` a `specs/AAAA-MM-DD-<slug>.md` (fecha del día en que se abre).
2. Llenar **Problema**, **Reglas** y **Criterios de aceptación** con el usuario. Las dudas van en **Preguntas abiertas**, no se inventan.
3. Estado `Borrador` → el usuario aprueba → `Aprobada`.
4. Crear la rama (`feature/<slug>`, mismo slug que la spec) y codificar. Cada criterio de aceptación debe tener un test.
5. Al cerrar la rama: estado `Hecha`, con la rama y los archivos tocados.
6. Si la spec obliga a una decisión técnica de largo plazo, registrarla también en `docs/decisiones/`.

## Reglas

- Una spec por requerimiento; si crece, se parte.
- Criterios de aceptación verificables ("dado / cuando / entonces"), no deseos ("que sea rápido").
- La spec no se borra al terminar: es el historial de por qué el sistema funciona así.

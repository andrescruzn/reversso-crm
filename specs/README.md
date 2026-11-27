# Specs

Una spec por requerimiento: **qué** se construye y **cómo se sabe que quedó bien**, escrita antes del código.

## Cómo crear una

1. Copia `_plantilla.md` a `AAAA-MM-DD-<slug>.md` (ejemplo: `2026-12-01-aprobacion-por-lote.md`).
2. Llénala con quien pidió el cambio. Lo que no esté claro va en **Preguntas abiertas**.
3. Cuando se apruebe, cambia el estado a `Aprobada` y crea la rama `feature/<slug>` con el mismo slug.
4. Al cerrar la rama, estado `Hecha`.

## Cuándo hace falta

- **Sí:** funcionalidad nueva, cambio de una regla de negocio, algo que afecta nómina, permisos o datos históricos.
- **No:** un error evidente, un ajuste visual menor o un refactor sin cambio de comportamiento.

## Estados

`Borrador` → `Aprobada` → `En curso` → `Hecha` (o `Descartada`, explicando por qué).

## Índice

| Spec | Estado |
|---|---|
| [Catálogo de vehículos](2026-11-27-catalogo-vehiculos.md) | Hecha |
| [Excel de horas para contabilidad](2026-11-27-reporte-excel-contabilidad.md) | Hecha |

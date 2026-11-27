---
name: documentation-standards
description: Cómo se comenta el código de Reversso CRM y el resumen obligatorio al cerrar una tarea (problema, causa raíz, cambio, seguridad, pendientes). Usar al escribir código nuevo y al terminar cualquier fix, feature o cambio.
allowed-tools: [Read]
metadata:
  version: "1.0.0"
  last_updated: "2026-11-27"
  origen: "adaptado de novocare-psp-backend/.claude/instructions/documentation-standards.md"
---

# Estándares de documentación

## Comentarios en el código

- Comentar **por qué**, no qué. El qué lo dice el código.
- Siempre comentar: reglas de negocio (Ley 2101, recargos, ventana de 7 días), validaciones no obvias, consultas complejas y decisiones que alguien podría "arreglar" por error.
- Comentarios en español, alineados al dominio ("jornada", "viaje", "turno"), no a la tecnología.
- Docblock en métodos públicos de services con la regla que implementan.
- Bloques largos divididos en pasos numerados:

```php
// 1. Cortar la jornada en segmentos día/noche y ordinario/festivo
// 2. Acumular segundos del turno y de la semana ISO
// 3. Clasificar como extra lo que pase de 8 h o del límite semanal
```

## Resumen obligatorio al cerrar una tarea

Sin que el usuario lo pida, al terminar cualquier fix o feature entregar:

1. **Problema** — qué fallaba y cómo lo notaba el usuario.
2. **Causa raíz** — archivo + línea + condición errónea.
3. **Cambio aplicado** — antes vs después.
4. **Seguridad del cambio** — qué casos no se afectan y qué se verificó (tests, Chrome, producción).
5. **Pendientes operativos** — migraciones, `npm run build:css`, pasos en el servidor, avisos a usuarios.

## Dónde va cada documento

| Tipo | Carpeta |
|---|---|
| Qué se va a construir y cómo se valida | `specs/` |
| Decisión técnica de largo plazo | `docs/decisiones/` |
| Cómo está armado el sistema | `docs/arquitectura/` |
| Cómo hacer una tarea (instalar, desplegar) | `docs/guias/` |
| Qué hacer en producción (respaldos, incidentes) | `docs/operacion/` |

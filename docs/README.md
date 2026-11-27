# Documentación

| Carpeta | Qué va ahí |
|---|---|
| [`arquitectura/`](arquitectura/) | Cómo está armado el sistema: módulos, capas, modelo de datos |
| [`decisiones/`](decisiones/) | Decisiones técnicas importantes (ADR), una por archivo y numeradas |
| [`guias/`](guias/) | Cómo hacer una tarea paso a paso: instalar, desplegar, agregar un módulo |
| [`operacion/`](operacion/) | Qué hacer en producción: respaldos, incidentes y la [configuración completa](operacion/configuracion.md) |

Las specs de cada requerimiento están en [`../specs/`](../specs/).

**Regla:** si un documento explica *por qué* algo es así, va en `decisiones/`; si explica *cómo hacerlo*, va en `guias/` u `operacion/`. Nada de secretos (contraseñas, tokens, `.env`) en estos archivos.

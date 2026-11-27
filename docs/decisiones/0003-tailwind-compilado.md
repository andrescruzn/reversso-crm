# 0003 — Tailwind compilado en vez del CDN

- **Fecha:** 2026-11-27 · **Estado:** Vigente

## Contexto

Los estilos se cargaban con el Play CDN de Tailwind, que compila en el navegador. En redes WiFi lentas o filtradas el script no cargaba y el conductor veía la app sin estilos.

## Decisión

Compilar los estilos localmente a `public/css/crm.css` (`npm run build:css`, configuración en `tailwind.config.cjs`) y subir ese archivo a git, porque el servidor no compila.

## Consecuencias

- La app carga igual en cualquier red.
- Después de agregar clases nuevas en una vista hay que correr `npm run build:css` y commitear `public/css/crm.css`; si se olvida, las clases nuevas no tienen estilo en producción.

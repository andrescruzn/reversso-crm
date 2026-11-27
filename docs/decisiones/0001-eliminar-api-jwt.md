# 0001 — Eliminar la API JWT

- **Fecha:** 2026-11-27 · **Estado:** Vigente

## Contexto

La app tenía una API REST con JWT (`tymon/jwt-auth`) que ninguna aplicación usaba. Su ruta de registro estaba abierta en producción y dejaba que cualquiera se creara una cuenta de **administrador**.

## Decisión

Eliminar la API completa: `routes/api.php`, sus controladores, requests, resources, `config/jwt.php` y el paquete. La app queda solo con sesión web.

## Consecuencias

- Se cierra el registro abierto y se reduce el código a mantener.
- Si en el futuro se necesita una app móvil, se diseña una API nueva (por ejemplo con Laravel Sanctum) con su spec en `specs/`, sin registro público.

# Operación

Qué hacer con la aplicación en producción (https://panel.reversso.com.co, Hostinger).

**Configuración completa del sistema:** [configuracion.md](configuracion.md).

## Rutina de cada lunes (no hay cron)

```bash
cd ~/domains/reversso.com.co/public_html/reversso-crm
php artisan backup:database --keep=90
php artisan maintenance:prune
```

## Revisar

- **Disco del hosting** (hPanel → Uso de recursos): el CRM pesa menos de 100 MB. Si el disco se llena, la app deja de guardar jornadas, sesiones y respaldos.
- **Logs:** `storage/logs/laravel-AAAA-MM-DD.log` (14 días, nivel `warning`).

## Incidentes

Registra cada incidente en un archivo `AAAA-MM-DD-<slug>.md` con: qué pasó, cómo se detectó, causa, arreglo y qué se hizo para que no se repita.

Los accesos (SSH, usuarios, tokens) **no** se escriben aquí.

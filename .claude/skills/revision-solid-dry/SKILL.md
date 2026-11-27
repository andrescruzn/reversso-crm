---
name: revision-solid-dry
description: Lista de chequeo de calidad (SOLID, DRY, capas, seguridad, tests) que se pasa sobre el diff antes de cerrar cualquier rama en Reversso CRM. Usar al terminar una feature o hotfix, antes de preguntar si se integra a main, o cuando el usuario pide revisar código.
allowed-tools: [Bash, Read, Grep, Glob]
metadata:
  version: "1.0.0"
  last_updated: "2026-11-27"
---

# Revisión SOLID + DRY antes de cerrar una rama

Revisar el diff completo de la rama: `git diff main...HEAD`. Reportar cada hallazgo con archivo y línea, y corregirlo antes de cerrar.

## 1. SOLID
- [ ] Cada clase nueva tiene una sola razón para cambiar. Un controlador que calcula, consulta y formatea → partir.
- [ ] Lo que puede variar (límites, tasas, fechas de ley) está en `config/`, no fijo en el código.
- [ ] Se inyectan contratos, no implementaciones (`new` de repositorios o services en un controlador = ❌).
- [ ] Ninguna interfaz nueva con métodos que nadie usa.

## 2. DRY
- [ ] Buscar si ya existía: `grep -rn "<concepto>" app/Common app/Modules`.
- [ ] Ninguna regla de negocio duplicada (días de edición, máximo de horas, estados de aprobación): se usan las constantes y métodos del modelo.
- [ ] Ninguna consulta copiada entre controladores; si se repite, va a un repositorio, scope o View Composer.

## 3. Capas
- [ ] Dirección de dependencias respetada (ver `code-organization`).
- [ ] Services devuelven datos crudos; el formato está en la vista.
- [ ] Sin lógica ni consultas en Blade.

## 4. Seguridad y datos
- [ ] Rutas nuevas dentro de `auth` + `active` + middleware de rol.
- [ ] El conductor solo ve y edita lo suyo (filtrar por `auth()->id()`).
- [ ] Cambios a jornadas/viajes pasan por `Audit::record()`.
- [ ] CSV con `Csv::safe`; fechas de la URL con `DateInput`.
- [ ] Escrituras que pueden duplicarse con `DB::transaction` + `lockForUpdate()`.
- [ ] Errores internos al log, mensaje genérico al usuario.

## 5. Cierre
- [ ] `php artisan test` en verde, con tests nuevos para cada regla nueva.
- [ ] `vendor/bin/pint` sin cambios pendientes (el CI corre `pint --test` y falla si hay código sin formatear).
- [ ] `npm run build:css` si cambiaron clases, y `public/css/crm.css` commiteado.
- [ ] Migraciones nuevas reversibles (`down()`), y anotadas para el deploy (`migrate --force`).
- [ ] Sin código muerto, `dd()`, `dump()` ni `console.log` olvidados.
- [ ] Spec marcada `Hecha` (si había) y resumen de cierre del skill `documentation-standards`.

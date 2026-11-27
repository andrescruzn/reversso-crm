# Excel de horas para contabilidad

- **Estado:** Hecha (2026-11-27)
- **Fecha:** 2026-11-27
- **Pedido por:** Administración (mejora B3)
- **Rama:** `feature/reporte-excel-contabilidad`

## Problema

El flujo con contabilidad es: Reversso envía un reporte de horas, y contabilidad lo valida y corrige antes de liquidar. Lo único disponible era un CSV con dos columnas agrupadas ("regulares" y "extras/recargos"). Contabilidad tenía que rearmarlo para separar las horas por tipo de recargo.

## Objetivo

Un botón **"Excel para contabilidad"** en Asistencia que descargue un `.xlsx` con formato, listo para revisar y corregir.

## Reglas

1. Usa los **mismos filtros** que la pantalla de Asistencia: rango de fechas y conductor, que es opcional.
2. **Hoja Resumen:** una fila por conductor con jornadas, las 8 categorías de nómina y el total. La fila TOTAL usa **fórmulas**, así que si contabilidad corrige una celda, el total se recalcula. Las 8 categorías:
   - ordinaria diurna y nocturna
   - dominical/festiva diurna y nocturna
   - extra diurna y nocturna
   - extra dominical/festiva diurna y nocturna
3. **Hoja Detalle:** una fila por jornada con entrada, salida, cómo se registró y las mismas 8 categorías. "Cómo se registró" puede ser:
   - *Normal*: marcada en el momento
   - *Manual*: registrada después por el conductor
   - *Editada*: corregida después de marcarla
   - *Abierta*: todavía sin salida
4. **Hoja Notas:** la regla de cálculo y los recargos vigentes, tomados de `config/overtime.php`, más la aclaración "contabilidad valida y corrige".
5. **Horas en decimales** (7,50 = 7 h 30 min), para multiplicar directo por el valor hora.
6. **Las cifras salen del mismo cálculo** que la pantalla y el CSV (`OvertimeCalculatorService` → `HoursBreakdown`). El Resumen cuadra con la suma del Detalle.
7. **Solo el administrador** puede descargarlo.

## Criterios de aceptación

- [x] El Excel trae las hojas Resumen, Detalle y Notas.
- [x] 07:00–17:00 un martes da 8 h ordinarias diurnas + 2 h extra diurnas. Una jornada manual queda marcada "Manual".
- [x] La fila TOTAL es una fórmula `SUM`.
- [x] Sin jornadas en el rango, el archivo sale válido y vacío.
- [x] El conductor no puede descargarlo.

## Fuera de alcance

- Valores en pesos: contabilidad aplica salario y valor hora.
- Importar de vuelta las correcciones de contabilidad.

## Cierre

- **Archivos:**
  - `Reports/Infrastructure/PayrollWorkbook.php` (solo formato)
  - `HoursBreakdown::CATEGORIES` y `byCategory`
  - `AttendanceReportService` (cuenta de jornadas)
  - `AttendanceReportController::exportExcel`, la ruta `attendance.export-excel` y el botón en `attendance-report`
- **Dependencia:** `phpoffice/phpspreadsheet` 3.10. `composer audit` limpio. Las extensiones necesarias ya están en el servidor.
- **Tests:** `tests/Feature/PayrollExcelTest.php` (3).
- **Verificado:** generado con datos locales. Las fórmulas, el congelado del encabezado, los filtros y el cruce Resumen = Detalle están bien. El formato se revisó en Chrome.

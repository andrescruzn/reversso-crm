# 0002 — Horas extra: 8 h por turno o límite semanal

- **Fecha:** 2026-11-27 · **Estado:** Vigente — **pendiente de validación por contabilidad**

## Contexto

El cálculo anterior solo aplicaba 8 h por día calendario y un corte el sábado a la 1 p. m.:
- nunca aplicaba el límite semanal de la Ley 2101;
- los domingos y festivos no generaban extras;
- el conteo se reiniciaba a medianoche;
- perdía los segundos.

## Decisión

- Es **extra** cada segundo que pase de **8 h en el turno** o del **límite semanal vigente** (47/46/44/42 h según la fecha), lo que ocurra primero. Se usa la semana ISO, de lunes a domingo.
- El turno no se reinicia a medianoche.
- Los domingos y festivos de Colombia (`ColombianHolidays`) también generan extra.
- El horario nocturno va de 19:00 a 06:00 desde el 2025-12-25; antes de esa fecha, de 21:00 a 06:00.
- La configuración está en `config/overtime.php`.

## Consecuencias

- Los reportes de meses anteriores cambian al recalcularse.
- Si contabilidad no la aprueba, se puede revertir con el commit `65a6a91`.
- Tests: `tests/Unit/OvertimeCalculatorServiceTest.php`.

# Catálogo de vehículos y kilometraje sugerido

- **Estado:** Borrador
- **Fecha:** 2026-11-27
- **Pedido por:** Administración (mejora B1)
- **Rama:** `feature/catalogo-vehiculos`

## Problema

La placa se escribe a mano. El campo sugiere las placas que el conductor ya usó, pero acepta cualquier texto. El kilometraje inicial también se escribe a mano. Los datos de producción (316 viajes) muestran el efecto:

| Placa escrita | Viajes | Qué pasó |
|---|---|---|
| `NOL000` | 312 | La placa real (a confirmar) |
| `NOL` | 3 | Viajes #188, #220 y #306: la placa quedó incompleta |
| `NNY042` | 1 | Viaje #24: su km (27.276) sigue la secuencia de `NOL000`, así que probablemente fue un error de escritura |
| — | — | Viaje #320: escribió 36.636 km cuando el carro estaba en 39.636 |

Con la placa mal escrita, la alerta "Km no cuadra" no compara contra los viajes reales del carro. El administrador tampoco puede ver el historial de un vehículo.

## Objetivo

El conductor **elige** el vehículo de una lista que mantiene el administrador. El sistema le **propone el kilometraje inicial** a partir del último viaje de ese carro y le **avisa** si el que escribe no cuadra.

## Reglas de negocio

1. Nueva tabla `vehicles`: placa única en mayúsculas sin espacios ni guiones, una descripción opcional (por ejemplo "Duster blanca") y un campo `activo`.
2. **Solo el administrador** crea, edita y desactiva vehículos. Un vehículo con viajes no se borra, se desactiva.
3. Al iniciar un viaje, registrar uno pasado o editar uno, la placa es una **lista de vehículos activos**. No se acepta una placa que no esté en el catálogo.
4. Al elegir el vehículo, el km inicial se **llena solo** con el último km final de ese vehículo. El conductor puede cambiarlo.
5. Si el km inicial es **menor** que el último km final del vehículo:
   - Con una diferencia grande (por ejemplo, más de 500 km), el sistema **pide confirmar** antes de guardar, porque casi siempre es un error de tecleo como el del #320.
   - La alerta "Km no cuadra" del administrador sigue funcionando igual.
6. `time_tracking.vehicle_plate` se mantiene como texto: los reportes, el CSV y el historial no cambian. No se agrega una llave foránea por ahora.
7. **Migración de datos:** se crea el catálogo con las placas reales y se corrigen las placas mal escritas de los viajes viejos. Cada corrección queda en el historial (`audits`) con el motivo "Corrección de placa (catálogo de vehículos)".

## Criterios de aceptación

- [ ] **Dado** un conductor, **cuando** abre "Iniciar viaje", **entonces** ve solo los vehículos activos y no puede escribir otra placa.
- [ ] **Dado** que `NOL000` terminó su último viaje en 39.902 km, **cuando** el conductor lo elige, **entonces** el km inicial aparece en 39.902.
- [ ] **Dado** un km inicial más de 500 km por debajo del último, **cuando** guarda, **entonces** se le pide confirmar y no se guarda sin esa confirmación.
- [ ] **Dado** una placa que no está en el catálogo o está inactiva (enviada a mano), **cuando** se guarda, **entonces** se rechaza con un mensaje claro.
- [ ] **Dado** un administrador, **cuando** entra a "Vehículos", **entonces** puede crear, editar y desactivar vehículos, y ve cuántos viajes y el último km de cada uno.
- [ ] **Dado** un conductor, **cuando** intenta entrar a "Vehículos", **entonces** no tiene acceso.
- [ ] Los viajes #24, #188, #220 y #306 quedan con la placa correcta, y cada cambio está en su historial.

## Fuera de alcance

- Asignar un vehículo fijo a cada conductor.
- Mantenimientos, SOAT, tecnomecánica o combustible.
- Cambiar `vehicle_plate` por una llave foránea (`vehicle_id`).

## Impacto

- **Datos:** una migración que crea `vehicles`, y un comando o seeder para el catálogo inicial y la corrección de placas, que se corre una vez en producción. Antes se hace un respaldo (`backup:database`).
- **Pantallas:**
  - los 3 formularios de viaje del conductor (iniciar, registro manual y edición), en celular
  - una pantalla nueva "Vehículos" para el admin, con su enlace en el menú
- **Despliegue:** `migrate --force`, el comando de catálogo inicial y `npm run build:css`.

## Preguntas abiertas

1. ¿`NOL000` es la placa real del carro, o es un valor de prueba? Si la real es otra, ¿cuál es?
2. ¿Los viajes con `NNY042` (#24) y `NOL` (#188, #220, #306) fueron en ese mismo carro?
3. ¿Hay otros vehículos que se vayan a usar pronto?
4. Un km inicial **menor** al último del carro, ¿se permite con confirmación, como está escrito, o se bloquea siempre?

## Cierre

- Archivos tocados:
- Tests:
- Verificado en:

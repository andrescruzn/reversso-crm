# Catálogo de vehículos y kilometraje sugerido

- **Estado:** Hecha (2026-11-27)
- **Fecha:** 2026-11-27
- **Pedido por:** Administración (mejora B1)
- **Rama:** `feature/catalogo-vehiculos`

## Problema

La placa se escribe a mano. El campo sugiere las placas que el conductor ya usó, pero acepta cualquier texto. El kilometraje inicial también se escribe a mano. Los datos de producción (316 viajes) muestran el efecto:

| Placa escrita | Viajes | Qué pasó |
|---|---|---|
| `NOL000` | 312 | La placa real del carro de la empresa (confirmado) |
| `NOL` | 3 | Viajes #188, #220 y #306: la placa quedó incompleta |
| `NNY042` | 1 | Viaje #24: vehículo particular real (confirmado), **no** es error |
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

## Decisiones (2026-11-27, ajustadas por el usuario)

Estas decisiones **reemplazan** las reglas 1, 2 y 7 de arriba:

1. **El catálogo arranca solo con `NOL000`**, el carro de la empresa. Se registra con su último km como referencia.
2. **Los viajes ya registrados no se tocan.** `NOL` y `NNY042` (este último es un vehículo particular) se quedan como estaban. Al editar un viaje viejo se acepta su placa aunque no esté en el catálogo.
3. **Si el carro no está en la lista**, el conductor lo agrega desde el mismo formulario del viaje con placa, km actual y una descripción opcional. Vuelve al viaje con el carro ya elegido y el km lleno. El admin también puede agregar, editar la descripción y activar o desactivar.
4. **Km inicial menor en más de 500 km** a la última lectura: se pide "Confirmo el kilometraje", no se bloquea. La última lectura es la **más reciente** entre el último viaje y el registro del carro.
5. **Pantalla de vehículos del admin**, por carro:
   - último km, con fecha y quién lo registró
   - km y viajes del mes
   - total de viajes
   - quién lo agregó

## Ampliación: tipo carro / moto (2026-11-27)

- **Tipo de vehículo:** cada uno es *Carro* o *Moto*. Se elige con dos botones grandes al agregarlo, tanto el conductor como el admin, y el admin puede corregirlo después.
- **Dónde se ve:**
  - en la lista del viaje: "NOL000 · Carro · Carro de la empresa" o "XYZ12D · Moto"
  - en la pantalla de vehículos, junto a la placa
- **Los existentes quedan como Carro.**
- **Por ahora es solo informativo:** reportes, CSV y horas extra no cambian.

## Cierre

- **Archivos:**
  - `database/migrations/2026_11_28_000000_create_vehicles_table.php`
  - `Fleet/Infrastructure/Models/Vehicle.php`
  - `Fleet/Application/Services/VehicleOdometerService.php`
  - `VehicleController`, `TimeTrackingController` (placa del catálogo + salto de km), `DashboardController`
  - `TripAlertService` (usa el mismo servicio de km)
  - Vistas: `conductor/_vehicle-select`, `_odometer-confirm`, `_modal-add-vehicle`, los 3 modales de viaje, `vehicles/index` y el menú
- **Tests:** `tests/Feature/VehicleTest.php` (15). Suite completa: 133 pasan.
- **Verificado en Chrome local**, en celular y escritorio:
  - agregar un vehículo desde "Iniciar viaje"
  - km sugerido
  - aviso y casilla de confirmación con 1.200 contra 52.340
  - iniciar y cerrar un viaje
  - pantalla de vehículos del admin

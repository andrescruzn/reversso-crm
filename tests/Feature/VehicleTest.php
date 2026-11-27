<?php

namespace Tests\Feature;

use App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance;
use App\Modules\Logistics\Fleet\Infrastructure\Models\Vehicle;
use App\Modules\Logistics\TimeTracking\Infrastructure\Models\TimeTracking;
use App\Modules\Users\Infrastructure\Models\Role;
use App\Modules\Users\Infrastructure\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Catálogo de vehículos — specs/2026-11-27-catalogo-vehiculos.md
 */
class VehicleTest extends TestCase
{
    use RefreshDatabase;

    private User $conductor;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::create(['name' => 'admin', 'display_name' => 'Administrador', 'description' => 'Admin']);
        $conductorRole = Role::create(['name' => 'conductor', 'display_name' => 'Conductor', 'description' => 'Driver']);

        $this->conductor = User::create(['name' => 'Conductor', 'email' => 'c@reversso.com', 'password' => 'password123', 'is_active' => true]);
        $this->conductor->assignRole($conductorRole);

        $this->admin = User::create(['name' => 'Admin', 'email' => 'a@reversso.com', 'password' => 'password123', 'is_active' => true]);
        $this->admin->assignRole($adminRole);

        UserAttendance::create(['user_id' => $this->conductor->id, 'check_in' => now()->subHours(2), 'status' => 'active']);
    }

    private function finishedTrip(string $plate, int $endKm, int $daysAgo = 1): TimeTracking
    {
        return TimeTracking::create([
            'user_id'        => $this->conductor->id,
            'vehicle_plate'  => $plate,
            'origin'         => 'A',
            'destination'    => 'B',
            'start_time'     => now()->subDays($daysAgo)->setTime(8, 0),
            'end_time'       => now()->subDays($daysAgo)->setTime(9, 0),
            'start_odometer' => $endKm - 20,
            'end_odometer'   => $endKm,
        ]);
    }

    private function start(array $data)
    {
        return $this->actingAs($this->conductor)->post(route('logistics.start'), $data + ['origin' => 'Oficina']);
    }

    // ------------------------------------------------------------------
    // Catálogo inicial
    // ------------------------------------------------------------------

    public function test_el_catalogo_arranca_con_el_carro_de_la_empresa(): void
    {
        $this->assertDatabaseHas('vehicles', ['plate' => 'NOL000', 'type' => 'carro', 'ownership' => 'empresa', 'description' => null, 'is_active' => true]);
    }

    // ------------------------------------------------------------------
    // Tipo carro / moto
    // ------------------------------------------------------------------

    public function test_se_agrega_una_moto_y_se_ve_su_tipo_en_la_lista(): void
    {
        $this->actingAs($this->conductor)->post(route('vehicles.store'), [
            'plate' => 'xyz12d', 'type' => 'moto', 'ownership' => 'particular', 'initial_odometer' => 8000,
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('vehicles', ['plate' => 'XYZ12D', 'type' => 'moto', 'ownership' => 'particular']);

        // Tarjetas: placa, tipo y etiqueta Empresa / Particular (sin el viejo texto "Carro de la empresa")
        $this->actingAs($this->conductor)->get(route('logistics.index'))
            ->assertSee('id="vp_XYZ12D"', false)
            ->assertSeeInOrder(['XYZ12D', 'Moto', 'Particular'])
            ->assertSeeInOrder(['NOL000', 'Carro', 'Empresa'])
            ->assertDontSee('Carro de la empresa');
    }

    public function test_el_tipo_es_obligatorio_y_solo_carro_o_moto(): void
    {
        $this->actingAs($this->conductor)->post(route('vehicles.store'), ['plate' => 'ABC123', 'ownership' => 'empresa', 'initial_odometer' => 1])
            ->assertSessionHasErrors('type', null, 'addVehicle');
        $this->actingAs($this->conductor)->post(route('vehicles.store'), ['plate' => 'ABC123', 'type' => 'bus', 'ownership' => 'empresa', 'initial_odometer' => 1])
            ->assertSessionHasErrors('type', null, 'addVehicle');

        $this->assertDatabaseMissing('vehicles', ['plate' => 'ABC123']);
    }

    public function test_hay_que_elegir_empresa_o_particular(): void
    {
        $this->actingAs($this->conductor)->post(route('vehicles.store'), ['plate' => 'ABC123', 'type' => 'carro', 'initial_odometer' => 1])
            ->assertSessionHasErrors('ownership', null, 'addVehicle');
        $this->actingAs($this->conductor)->post(route('vehicles.store'), ['plate' => 'ABC123', 'type' => 'carro', 'ownership' => 'alquilado', 'initial_odometer' => 1])
            ->assertSessionHasErrors('ownership', null, 'addVehicle');

        $this->assertDatabaseMissing('vehicles', ['plate' => 'ABC123']);
    }

    public function test_el_admin_corrige_el_tipo(): void
    {
        $vehicle = Vehicle::create(['plate' => 'XYZ12D', 'initial_odometer' => 0]);

        $this->actingAs($this->admin)->put(route('vehicles.update', $vehicle->id), ['type' => 'moto', 'ownership' => 'particular'])
            ->assertSessionHas('success');

        $this->assertSame('moto', $vehicle->fresh()->type);
        $this->assertSame('particular', $vehicle->fresh()->ownership);
        $this->actingAs($this->admin)->get(route('vehicles.index'))->assertSee('Moto');
    }

    public function test_el_conductor_ve_solo_vehiculos_activos_con_su_ultimo_km(): void
    {
        Vehicle::create(['plate' => 'OLD999', 'is_active' => false]);
        $this->finishedTrip('NOL000', 39902);

        $this->actingAs($this->conductor)->get(route('logistics.index'))
            ->assertOk()
            ->assertSee('value="NOL000"', false)
            ->assertSee('data-km="39902"', false)
            ->assertDontSee('value="OLD999"', false);
    }

    // ------------------------------------------------------------------
    // Placa del catálogo
    // ------------------------------------------------------------------

    public function test_no_se_acepta_una_placa_fuera_del_catalogo(): void
    {
        $this->start(['vehicle_plate' => 'ZZZ111', 'start_odometer' => 100])
            ->assertSessionHasErrors('vehicle_plate', null, 'startTrip');

        $this->assertDatabaseCount('time_tracking', 0);
    }

    public function test_no_se_acepta_un_vehiculo_desactivado(): void
    {
        Vehicle::where('plate', 'NOL000')->update(['is_active' => false]);

        $this->start(['vehicle_plate' => 'NOL000', 'start_odometer' => 100])
            ->assertSessionHasErrors('vehicle_plate', null, 'startTrip');
    }

    public function test_la_placa_se_normaliza_antes_de_comparar(): void
    {
        $this->start(['vehicle_plate' => ' nol-000 ', 'start_odometer' => 100])->assertSessionHas('success');

        $this->assertDatabaseHas('time_tracking', ['vehicle_plate' => 'NOL000']);
    }

    public function test_editar_un_viaje_viejo_conserva_su_placa_fuera_del_catalogo(): void
    {
        $trip = $this->finishedTrip('NNY042', 27289);

        $this->actingAs($this->conductor)->put(route('logistics.my-trip.update', $trip->id), [
            'vehicle_plate'  => 'NNY042',
            'origin'         => 'A',
            'destination'    => 'C',
            'start_time'     => $trip->start_time->format('Y-m-d H:i'),
            'end_time'       => $trip->end_time->format('Y-m-d H:i'),
            'start_odometer' => 27269,
            'end_odometer'   => 27289,
        ])->assertSessionHas('success');

        $this->assertSame('C', $trip->fresh()->destination);
    }

    // ------------------------------------------------------------------
    // Kilometraje
    // ------------------------------------------------------------------

    public function test_km_muy_por_debajo_del_ultimo_pide_confirmacion(): void
    {
        $this->finishedTrip('NOL000', 39636);

        // Caso real del viaje #320: 36.636 en vez de 39.636
        $this->start(['vehicle_plate' => 'NOL000', 'start_odometer' => 36636])
            ->assertSessionHasErrors('odometer_jump', null, 'startTrip');
        $this->assertDatabaseCount('time_tracking', 1);

        $this->start(['vehicle_plate' => 'NOL000', 'start_odometer' => 36636, 'confirm_odometer' => '1'])
            ->assertSessionHas('success');
        $this->assertDatabaseCount('time_tracking', 2);
    }

    public function test_una_diferencia_pequena_no_pide_confirmacion(): void
    {
        $this->finishedTrip('NOL000', 39636);

        $this->start(['vehicle_plate' => 'NOL000', 'start_odometer' => 39600])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
    }

    public function test_sin_viajes_compara_contra_el_km_con_que_se_registro(): void
    {
        Vehicle::create(['plate' => 'ABC123', 'initial_odometer' => 50000, 'created_by' => $this->conductor->id]);

        $this->start(['vehicle_plate' => 'ABC123', 'start_odometer' => 5000])
            ->assertSessionHasErrors('odometer_jump', null, 'startTrip');
    }

    public function test_el_registro_mas_reciente_gana_sobre_viajes_viejos_de_la_placa(): void
    {
        // Viajes de antes de existir el catálogo con esa placa (km bajos)
        $this->finishedTrip('ABC123', 1120, daysAgo: 3);
        Vehicle::create(['plate' => 'ABC123', 'initial_odometer' => 52340]);

        $this->actingAs($this->conductor)->get(route('logistics.index'))
            ->assertSee('data-km="52340"', false);

        $this->start(['vehicle_plate' => 'ABC123', 'start_odometer' => 1200])
            ->assertSessionHasErrors('odometer_jump', null, 'startTrip');
    }

    public function test_viaje_manual_compara_contra_el_viaje_anterior_a_su_fecha(): void
    {
        $this->finishedTrip('NOL000', 30000, daysAgo: 5);
        $this->finishedTrip('NOL000', 39000, daysAgo: 1);

        // Viaje de hace 3 días: el anterior es el de 30.000, no el de 39.000
        $this->actingAs($this->conductor)->post(route('logistics.manual-trip'), [
            'vehicle_plate'  => 'NOL000',
            'origin'         => 'A',
            'destination'    => 'B',
            'start_time'     => now()->subDays(3)->setTime(8, 0)->format('Y-m-d H:i'),
            'end_time'       => now()->subDays(3)->setTime(9, 0)->format('Y-m-d H:i'),
            'start_odometer' => 30010,
            'end_odometer'   => 30050,
        ])->assertSessionHasNoErrors()->assertSessionHas('success');
    }

    // ------------------------------------------------------------------
    // Agregar vehículo
    // ------------------------------------------------------------------

    public function test_el_conductor_agrega_un_vehiculo_y_vuelve_al_viaje(): void
    {
        $this->actingAs($this->conductor)
            ->from(route('logistics.index'))
            ->post(route('vehicles.store'), [
                'plate'            => 'abc-123',
                'type'             => 'carro',
                'ownership'        => 'empresa',
                'initial_odometer' => 12345,
                'return_modal'     => 'modal-start-trip',
            ])
            ->assertRedirect(route('logistics.index'))
            ->assertSessionHas('open_modal', 'modal-start-trip')
            ->assertSessionHasInput('vehicle_plate', 'ABC123')
            ->assertSessionHasInput('start_odometer', 12345);

        $this->assertDatabaseHas('vehicles', [
            'plate' => 'ABC123', 'initial_odometer' => 12345, 'is_active' => true, 'created_by' => $this->conductor->id,
        ]);

        // Y desde ya se puede usar
        $this->start(['vehicle_plate' => 'ABC123', 'start_odometer' => 12345])->assertSessionHas('success');
    }

    public function test_no_se_duplica_una_placa_ni_se_acepta_una_invalida(): void
    {
        $this->actingAs($this->conductor)->post(route('vehicles.store'), ['plate' => 'nol000', 'type' => 'carro', 'ownership' => 'empresa', 'initial_odometer' => 1])
            ->assertSessionHasErrors('plate', null, 'addVehicle');

        $this->actingAs($this->conductor)->post(route('vehicles.store'), ['plate' => 'AB', 'type' => 'carro', 'ownership' => 'empresa', 'initial_odometer' => 1])
            ->assertSessionHasErrors('plate', null, 'addVehicle');

        $this->assertDatabaseCount('vehicles', 1);
    }

    // ------------------------------------------------------------------
    // Pantalla del administrador
    // ------------------------------------------------------------------

    public function test_el_admin_ve_el_catalogo_y_el_conductor_no(): void
    {
        $this->finishedTrip('NOL000', 39902, daysAgo: 0);

        $this->actingAs($this->admin)->get(route('vehicles.index'))
            ->assertOk()
            ->assertSee('NOL000')
            ->assertSee('39.902');

        $this->actingAs($this->conductor)->get(route('vehicles.index'))->assertRedirect(route('dashboard'));
    }

    public function test_el_admin_edita_la_descripcion_y_desactiva(): void
    {
        $vehicle = Vehicle::where('plate', 'NOL000')->first();

        $this->actingAs($this->admin)->put(route('vehicles.update', $vehicle->id), ['type' => 'carro', 'ownership' => 'empresa', 'description' => 'Duster blanca'])
            ->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('vehicles.toggle-active', $vehicle->id))
            ->assertSessionHas('success');

        $vehicle->refresh();
        $this->assertSame('Duster blanca', $vehicle->description);
        $this->assertFalse($vehicle->is_active);

        // El conductor no puede desactivar
        $this->actingAs($this->conductor)->post(route('vehicles.toggle-active', $vehicle->id))
            ->assertRedirect(route('dashboard'));
        $this->assertFalse($vehicle->fresh()->is_active);
    }
}

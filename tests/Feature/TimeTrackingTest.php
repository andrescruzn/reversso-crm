<?php

namespace Tests\Feature;

use App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance;
use App\Modules\Logistics\Fleet\Infrastructure\Models\Vehicle;
use App\Modules\Logistics\TimeTracking\Infrastructure\Models\TimeTracking;
use App\Modules\Users\Infrastructure\Models\Role;
use App\Modules\Users\Infrastructure\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimeTrackingTest extends TestCase
{
    use RefreshDatabase;

    private User $conductor;

    protected function setUp(): void
    {
        parent::setUp();

        // Placas usadas por estas pruebas, en el catálogo de vehículos
        foreach (['ABC123', 'XYZ789'] as $plate) {
            Vehicle::create(['plate' => $plate, 'initial_odometer' => 0]);
        }

        Role::create(['name' => 'admin', 'display_name' => 'Administrador', 'description' => 'Admin']);
        $conductorRole = Role::create(['name' => 'conductor', 'display_name' => 'Conductor', 'description' => 'Driver']);

        $this->conductor = User::create([
            'name'      => 'Conductor Test',
            'email'     => 'conductor@reversso.com',
            'password'  => 'password123',
            'is_active' => true,
        ]);
        $this->conductor->assignRole($conductorRole);
    }

    private function createActiveAttendance(): void
    {
        UserAttendance::create([
            'user_id'  => $this->conductor->id,
            'check_in' => now(),
            'status'   => 'active',
        ]);
    }

    public function test_conductor_can_start_trip_with_active_attendance(): void
    {
        $this->createActiveAttendance();

        $response = $this->actingAs($this->conductor)->post(route('logistics.start'), [
            'vehicle_plate'  => 'ABC123',
            'origin'         => 'Bogota',
            'start_odometer' => 10000,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('time_tracking', [
            'user_id'       => $this->conductor->id,
            'vehicle_plate' => 'ABC123',
            'origin'        => 'Bogota',
        ]);
    }

    public function test_conductor_cannot_start_trip_without_attendance(): void
    {
        // No active attendance
        $response = $this->actingAs($this->conductor)->post(route('logistics.start'), [
            'vehicle_plate'  => 'ABC123',
            'origin'         => 'Bogota',
            'start_odometer' => 10000,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors([], null, 'startTrip');
    }

    public function test_conductor_can_end_trip(): void
    {
        $this->createActiveAttendance();

        // Start trip
        TimeTracking::create([
            'user_id'        => $this->conductor->id,
            'start_time'     => now(),
            'vehicle_plate'  => 'ABC123',
            'origin'         => 'Bogota',
            'start_odometer' => 10000,
        ]);

        $response = $this->actingAs($this->conductor)->post(route('logistics.end'), [
            'destination'  => 'Medellin',
            'end_odometer' => 10500,
            'observations' => 'Sin novedades',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $trip = TimeTracking::where('user_id', $this->conductor->id)->first();
        $this->assertEquals('Medellin', $trip->destination);
        $this->assertNotNull($trip->end_time);
    }

    public function test_end_odometer_must_be_valid(): void
    {
        $this->createActiveAttendance();

        // Start trip
        TimeTracking::create([
            'user_id'        => $this->conductor->id,
            'start_time'     => now(),
            'vehicle_plate'  => 'ABC123',
            'origin'         => 'Bogota',
            'start_odometer' => 10000,
        ]);

        // End with odometer less than start
        $response = $this->actingAs($this->conductor)->post(route('logistics.end'), [
            'destination'  => 'Medellin',
            'end_odometer' => 5000, // Less than start
        ]);

        $response->assertRedirect();
        // Should have errors (either validation or business logic)
        $trip = TimeTracking::where('user_id', $this->conductor->id)->first();
        // Trip should still be open (end_time null) if validation failed
        $this->assertNull($trip->end_time);
    }

    public function test_vehicle_plate_is_uppercased(): void
    {
        $this->createActiveAttendance();

        $this->actingAs($this->conductor)->post(route('logistics.start'), [
            'vehicle_plate'  => 'abc123',
            'origin'         => 'Bogota',
            'start_odometer' => 10000,
        ]);

        $this->assertDatabaseHas('time_tracking', [
            'vehicle_plate' => 'ABC123',
        ]);
    }

    public function test_start_trip_validation_requires_fields(): void
    {
        $this->createActiveAttendance();

        $response = $this->actingAs($this->conductor)->post(route('logistics.start'), []);

        $response->assertRedirect();
        $response->assertSessionHasErrors([], null, 'startTrip');
    }

    // ------------------------------------------------------------------
    // Edición de viajes
    // ------------------------------------------------------------------

    private function closedTrip(array $extra = []): TimeTracking
    {
        return TimeTracking::create(array_merge([
            'user_id'        => $this->conductor->id,
            'vehicle_plate'  => 'ABC123',
            'origin'         => 'Oficina Reversso',
            'destination'    => 'Cliente',
            'start_time'     => now()->subDays(1)->setTime(8, 0),
            'end_time'       => now()->subDays(1)->setTime(9, 0),
            'start_odometer' => 1000,
            'end_odometer'   => 1050,
        ], $extra));
    }

    private function tripPayload(array $override = []): array
    {
        return array_merge([
            'vehicle_plate'  => 'xyz789',
            'origin'         => 'Oficina Reversso',
            'destination'    => 'Bodega',
            'start_time'     => now()->subDays(1)->setTime(8, 0)->format('Y-m-d H:i'),
            'end_time'       => now()->subDays(1)->setTime(10, 0)->format('Y-m-d H:i'),
            'start_odometer' => 1000,
            'end_odometer'   => 1080,
        ], $override);
    }

    public function test_conductor_can_edit_pending_trip(): void
    {
        $trip = $this->closedTrip();

        $this->actingAs($this->conductor)
            ->put(route('logistics.my-trip.update', $trip->id), $this->tripPayload())
            ->assertSessionHas('success');

        $trip->refresh();
        $this->assertSame('XYZ789', $trip->vehicle_plate);
        $this->assertSame('Bodega', $trip->destination);
        $this->assertSame(1080, $trip->end_odometer);
        $this->assertNotNull($trip->edited_at);
        $this->assertNull($trip->approved_by);
    }

    public function test_conductor_cannot_edit_approved_trip(): void
    {
        $trip = $this->closedTrip(['approved_by' => 1, 'approved_at' => now()]);

        $this->actingAs($this->conductor)
            ->put(route('logistics.my-trip.update', $trip->id), $this->tripPayload())
            ->assertSessionHas('error');

        $trip->refresh();
        $this->assertSame('Cliente', $trip->destination);
        $this->assertNull($trip->edited_at);
    }

    public function test_editing_disapproved_trip_returns_it_to_pending(): void
    {
        $trip = $this->closedTrip(['approved_by' => 0, 'approved_at' => null]);

        $this->actingAs($this->conductor)
            ->put(route('logistics.my-trip.update', $trip->id), $this->tripPayload())
            ->assertSessionHas('success');

        $trip->refresh();
        $this->assertNull($trip->approved_by);
        $this->assertNull($trip->approved_at);
        $this->assertNotNull($trip->edited_at);
    }

    public function test_edit_trip_validates_odometer(): void
    {
        $trip = $this->closedTrip();

        $this->actingAs($this->conductor)
            ->put(route('logistics.my-trip.update', $trip->id), $this->tripPayload(['end_odometer' => 900]))
            ->assertSessionHasErrors('end_odometer', null, 'editTrip');

        $this->assertNull($trip->fresh()->edited_at);
    }

    public function test_conductor_cannot_delete_approved_trip(): void
    {
        $trip = $this->closedTrip(['approved_by' => 1, 'approved_at' => now()]);

        $this->actingAs($this->conductor)
            ->delete(route('logistics.manual-trip.delete', $trip->id))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('time_tracking', ['id' => $trip->id]);
    }

    public function test_conductor_cannot_edit_another_users_trip(): void
    {
        $other = User::create([
            'name' => 'Otro', 'email' => 'otro@reversso.com', 'password' => 'password123', 'is_active' => true,
        ]);
        $trip = $this->closedTrip(['user_id' => $other->id]);

        $this->actingAs($this->conductor)
            ->put(route('logistics.my-trip.update', $trip->id), $this->tripPayload())
            ->assertSessionHas('error');

        $this->assertNull($trip->fresh()->edited_at);
    }

    public function test_logistics_page_renders_with_edit_controls(): void
    {
        $this->closedTrip();

        $this->actingAs($this->conductor)
            ->get(route('logistics.index'))
            ->assertOk()
            ->assertSee('Editar Viaje')
            ->assertSee('openEditTripModal', false);
    }

    // ------------------------------------------------------------------
    // Fase 1: doble toque y fechas
    // ------------------------------------------------------------------

    public function test_second_start_does_not_create_a_second_active_trip(): void
    {
        $this->createActiveAttendance();
        $payload = ['vehicle_plate' => 'ABC123', 'origin' => 'Oficina Reversso', 'start_odometer' => 1000];

        $this->actingAs($this->conductor)->post(route('logistics.start'), $payload)->assertSessionHas('success');
        $this->actingAs($this->conductor)->post(route('logistics.start'), $payload)
            ->assertSessionHasErrors('start', null, 'startTrip');

        $this->assertSame(1, TimeTracking::where('user_id', $this->conductor->id)->whereNull('end_time')->count());
    }

    public function test_manual_trip_cannot_be_in_the_future(): void
    {
        $this->actingAs($this->conductor)->post(route('logistics.manual-trip'), [
            'vehicle_plate'  => 'ABC123',
            'origin'         => 'A',
            'destination'    => 'B',
            'start_time'     => now()->addDay()->setTime(8, 0)->format('Y-m-d H:i'),
            'end_time'       => now()->addDay()->setTime(9, 0)->format('Y-m-d H:i'),
            'start_odometer' => 10,
            'end_odometer'   => 20,
        ])->assertSessionHasErrors('start_time', null, 'manualTrip');

        $this->assertSame(0, TimeTracking::count());
    }
}

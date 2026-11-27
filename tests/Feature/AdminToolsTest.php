<?php

namespace Tests\Feature;

use App\Common\Audit\Audit;
use App\Common\Support\Csv;
use App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance;
use App\Modules\Logistics\TimeTracking\Application\Services\TripAlertService;
use App\Modules\Logistics\TimeTracking\Infrastructure\Models\TimeTracking;
use App\Modules\Users\Infrastructure\Models\Role;
use App\Modules\Users\Infrastructure\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminToolsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $conductor;
    private User $otro;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::create(['name' => 'admin', 'display_name' => 'Administrador', 'description' => 'Admin']);
        $conductorRole = Role::create(['name' => 'conductor', 'display_name' => 'Conductor', 'description' => 'Driver']);

        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@test.com', 'password' => 'password123', 'is_active' => true]);
        $this->admin->assignRole($adminRole);

        $this->conductor = User::create(['name' => 'Jeff', 'email' => 'jeff@test.com', 'password' => 'password123', 'is_active' => true]);
        $this->conductor->assignRole($conductorRole);

        $this->otro = User::create(['name' => 'Otro', 'email' => 'otro@test.com', 'password' => 'password123', 'is_active' => true]);
        $this->otro->assignRole($conductorRole);
    }

    private function shift(User $u, string $in, ?string $out): UserAttendance
    {
        return UserAttendance::create([
            'user_id' => $u->id, 'check_in' => $in, 'check_out' => $out,
            'status' => $out ? 'completed' : 'active',
        ]);
    }

    private function trip(User $u, string $start, string $end, array $extra = []): TimeTracking
    {
        return TimeTracking::create(array_merge([
            'user_id' => $u->id, 'vehicle_plate' => 'NOL000', 'origin' => 'A', 'destination' => 'B',
            'start_time' => $start, 'end_time' => $end, 'start_odometer' => 100, 'end_odometer' => 120,
        ], $extra));
    }

    // ------------------------------------------------------------------
    // Corrección de jornadas por el admin
    // ------------------------------------------------------------------

    public function test_admin_closes_forgotten_open_shift_with_reason_and_audit(): void
    {
        $day = now()->subDays(3)->format('Y-m-d');
        $a = $this->shift($this->conductor, "$day 07:00", null);

        $this->actingAs($this->admin)->put(route('attendance.admin.update', $a->id), [
            'check_in'  => "$day 07:00",
            'check_out' => "$day 17:30",
            'reason'    => 'Olvidó marcar salida, confirmó por teléfono',
        ])->assertRedirect(route('attendance.admin.edit', $a->id))->assertSessionHas('success');

        $a->refresh();
        $this->assertSame("$day 17:30", $a->check_out->format('Y-m-d H:i'));
        $this->assertSame('completed', $a->status);

        $audit = Audit::where('auditable_type', 'attendance')->where('auditable_id', $a->id)->first();
        $this->assertSame('admin_closed', $audit->action);
        $this->assertSame($this->admin->id, $audit->user_id);
        $this->assertSame('Olvidó marcar salida, confirmó por teléfono', $audit->reason);
        $this->assertArrayHasKey('check_out', $audit->new_values);
    }

    public function test_admin_correction_requires_reason(): void
    {
        $day = now()->subDays(3)->format('Y-m-d');
        $a = $this->shift($this->conductor, "$day 07:00", "$day 16:00");

        $this->actingAs($this->admin)->put(route('attendance.admin.update', $a->id), [
            'check_in' => "$day 07:00", 'check_out' => "$day 17:00",
        ])->assertSessionHasErrors('reason');

        $this->assertSame('16:00', $a->fresh()->check_out->format('H:i'));
        $this->assertSame(0, Audit::count());
    }

    public function test_admin_correction_rejects_overlap(): void
    {
        $day = now()->subDays(3)->format('Y-m-d');
        $this->shift($this->conductor, "$day 13:00", "$day 18:00");
        $a = $this->shift($this->conductor, "$day 07:00", "$day 12:00");

        $this->actingAs($this->admin)->put(route('attendance.admin.update', $a->id), [
            'check_in' => "$day 07:00", 'check_out' => "$day 14:00", 'reason' => 'Ajuste de prueba',
        ])->assertSessionHasErrors('check_in');
    }

    public function test_back_to_back_shifts_are_not_an_overlap(): void
    {
        $day = now()->subDays(3)->format('Y-m-d');
        $this->shift($this->conductor, "$day 12:00", "$day 18:00");
        $a = $this->shift($this->conductor, "$day 07:00", "$day 11:00");

        $this->actingAs($this->admin)->put(route('attendance.admin.update', $a->id), [
            'check_in' => "$day 07:00", 'check_out' => "$day 12:00", 'reason' => 'Termina justo al empezar la otra',
        ])->assertSessionHasNoErrors();
    }

    public function test_admin_annuls_shift_with_reason(): void
    {
        $day = now()->subDays(3)->format('Y-m-d');
        $a = $this->shift($this->conductor, "$day 07:00", "$day 16:00");

        $this->actingAs($this->admin)->delete(route('attendance.admin.destroy', $a->id), ['reason' => 'Duplicada'])
            ->assertSessionHas('success');

        $this->assertSoftDeleted('user_attendance', ['id' => $a->id]);
        $this->assertDatabaseHas('audits', ['auditable_id' => $a->id, 'action' => 'admin_deleted', 'reason' => 'Duplicada']);
    }

    public function test_conductor_cannot_use_admin_attendance_tools(): void
    {
        $a = $this->shift($this->conductor, now()->subDays(3)->format('Y-m-d') . ' 07:00', null);

        // El middleware de rol lo saca (redirección), y nada cambia
        $this->actingAs($this->conductor)->get(route('attendance.admin.edit', $a->id))->assertRedirect();
        $this->actingAs($this->conductor)->put(route('attendance.admin.update', $a->id), [
            'check_in' => '2026-01-01 07:00', 'check_out' => '2026-01-01 08:00', 'reason' => 'yo mismo',
        ])->assertRedirect();

        $this->assertNull($a->fresh()->check_out);
        $this->assertSame(0, Audit::count());
    }

    public function test_admin_edit_page_shows_history(): void
    {
        $day = now()->subDays(2)->format('Y-m-d');
        $a = $this->shift($this->conductor, "$day 07:00", "$day 16:00");

        // El conductor la edita → queda en el historial
        $this->actingAs($this->conductor)->put(route('attendance.update', $a->id), [
            'check_in' => "$day 07:00", 'check_out' => "$day 17:00",
        ])->assertSessionHas('success');

        $this->actingAs($this->admin)->get(route('attendance.admin.edit', $a->id))
            ->assertOk()
            ->assertSee('Historial de cambios')
            ->assertSee('Editó')
            ->assertSee('Jeff');
    }

    // ------------------------------------------------------------------
    // Viajes: lote, alertas, auditoría
    // ------------------------------------------------------------------

    public function test_bulk_approve_only_approves_closed_unapproved_trips(): void
    {
        $t1 = $this->trip($this->conductor, '2026-11-24 08:00', '2026-11-24 09:00');
        $t2 = $this->trip($this->conductor, '2026-11-24 10:00', '2026-11-24 11:00', ['approved_by' => 0]);
        $open = TimeTracking::create([
            'user_id' => $this->conductor->id, 'vehicle_plate' => 'NOL000', 'origin' => 'A',
            'start_time' => now()->subHour(), 'start_odometer' => 200,
        ]);

        $this->actingAs($this->admin)->post(route('logistics.approve-bulk'), ['ids' => [$t1->id, $t2->id, $open->id]])
            ->assertSessionHas('success');

        $this->assertSame($this->admin->id, (int) $t1->fresh()->approved_by);
        $this->assertSame($this->admin->id, (int) $t2->fresh()->approved_by);
        $this->assertNull($open->fresh()->approved_by);
        $this->assertSame(2, Audit::where('action', 'approved')->count());
    }

    public function test_approve_and_disapprove_are_audited_and_show_approver(): void
    {
        $t = $this->trip($this->conductor, '2026-11-24 08:00', '2026-11-24 09:00');

        $this->actingAs($this->admin)->post(route('logistics.approve', $t->id));
        $this->actingAs($this->admin)->get(route('logistics.trip.show', $t->id))
            ->assertOk()
            ->assertSee('Aprobado por')
            ->assertSee('Admin');

        $this->actingAs($this->admin)->post(route('logistics.disapprove', $t->id));
        $this->assertSame(['approved', 'disapproved'], Audit::orderBy('id')->pluck('action')->all());
    }

    public function test_trip_alerts(): void
    {
        $alerts = app(TripAlertService::class);

        // Sin jornada
        $t = $this->trip($this->conductor, '2026-11-24 08:00', '2026-11-24 09:00', ['start_odometer' => 100, 'end_odometer' => 120]);
        $this->assertContains('no_attendance', array_column($alerts->for($t), 'code'));

        // Con jornada → sin esa alerta
        $this->shift($this->conductor, '2026-11-24 07:00', '2026-11-24 17:00');
        $this->assertNotContains('no_attendance', array_column($alerts->for($t), 'code'));

        // Km no cuadra: el siguiente viaje de la placa empieza en 110 (< 120)
        $t2 = $this->trip($this->conductor, '2026-11-24 10:00', '2026-11-24 11:00', ['start_odometer' => 110, 'end_odometer' => 130]);
        $this->assertContains('odometer', array_column($alerts->for($t2), 'code'));

        // Se cruza con otro viaje propio
        $t3 = $this->trip($this->conductor, '2026-11-24 10:30', '2026-11-24 12:00', ['vehicle_plate' => 'XYZ999', 'start_odometer' => 5]);
        $this->assertContains('overlap', array_column($alerts->for($t3), 'code'));

        // Misma placa en otro conductor al mismo tiempo
        $t4 = $this->trip($this->otro, '2026-11-24 08:30', '2026-11-24 08:45', ['start_odometer' => 500, 'end_odometer' => 510]);
        $this->assertContains('plate_conflict', array_column($alerts->for($t4), 'code'));
    }

    public function test_driver_trip_edit_and_delete_are_audited(): void
    {
        $t = $this->trip($this->conductor, now()->subDay()->setTime(8, 0), now()->subDay()->setTime(9, 0));

        $this->actingAs($this->conductor)->put(route('logistics.my-trip.update', $t->id), [
            'vehicle_plate' => 'NOL000', 'origin' => 'A', 'destination' => 'Bodega',
            'start_time' => now()->subDay()->setTime(8, 0)->format('Y-m-d H:i'),
            'end_time' => now()->subDay()->setTime(9, 30)->format('Y-m-d H:i'),
            'start_odometer' => 100, 'end_odometer' => 125,
        ])->assertSessionHas('success');

        $u = Audit::where('action', 'updated')->first();
        $this->assertSame('B', $u->old_values['destination']);
        $this->assertSame('Bodega', $u->new_values['destination']);

        $this->actingAs($this->conductor)->delete(route('logistics.manual-trip.delete', $t->id))->assertSessionHas('success');
        $this->assertDatabaseHas('audits', ['auditable_id' => $t->id, 'action' => 'deleted']);
    }

    // ------------------------------------------------------------------
    // Pendientes, CSV
    // ------------------------------------------------------------------

    public function test_admin_home_shows_pending_counts_and_attendance_card(): void
    {
        $this->trip($this->conductor, '2026-11-24 08:00', '2026-11-24 09:00');
        $this->shift($this->conductor, now()->subDays(2)->format('Y-m-d') . ' 07:00', null);

        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('viajes por aprobar')
            ->assertSee('jornadas abiertas hace más de 12 h')
            ->assertSee(route('attendance.report'), false);
    }

    public function test_csv_values_are_protected_against_formulas(): void
    {
        $this->assertSame("'=HYPERLINK(\"x\")", Csv::safe('=HYPERLINK("x")'));
        $this->assertSame("'+57 300", Csv::safe('+57 300'));
        $this->assertSame('Bodega Felipe', Csv::safe('Bodega Felipe'));
    }
}

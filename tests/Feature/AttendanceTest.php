<?php

namespace Tests\Feature;

use App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance;
use App\Modules\Users\Infrastructure\Models\Role;
use App\Modules\Users\Infrastructure\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User $conductor;

    protected function setUp(): void
    {
        parent::setUp();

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

    public function test_conductor_can_check_in(): void
    {
        $response = $this->actingAs($this->conductor)->post(route('attendance.checkin'));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('user_attendance', [
            'user_id' => $this->conductor->id,
            'status'  => 'active',
        ]);
    }

    public function test_conductor_cannot_check_in_twice(): void
    {
        // First check-in
        $this->actingAs($this->conductor)->post(route('attendance.checkin'));

        // Second check-in should fail
        $response = $this->actingAs($this->conductor)->post(route('attendance.checkin'));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        // Only one record
        $this->assertEquals(1, UserAttendance::where('user_id', $this->conductor->id)->count());
    }

    public function test_conductor_can_check_out(): void
    {
        // Check in first
        $this->actingAs($this->conductor)->post(route('attendance.checkin'));

        // Check out
        $response = $this->actingAs($this->conductor)->post(route('attendance.checkout'));

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success');

        $attendance = UserAttendance::where('user_id', $this->conductor->id)->first();
        $this->assertEquals('completed', $attendance->status);
        $this->assertNotNull($attendance->check_out);
    }

    public function test_conductor_cannot_check_out_without_check_in(): void
    {
        $response = $this->actingAs($this->conductor)->post(route('attendance.checkout'));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_check_in_with_holiday_flag(): void
    {
        $response = $this->actingAs($this->conductor)->post(route('attendance.checkin'), [
            'is_holiday' => '1',
        ]);

        $response->assertRedirect();

        $attendance = UserAttendance::where('user_id', $this->conductor->id)->first();
        $this->assertTrue((bool) $attendance->is_holiday);
    }

    public function test_manual_attendance_is_flagged_as_manual(): void
    {
        $this->actingAs($this->conductor)->post(route('attendance.manual'), [
            'check_in'  => now()->subDays(2)->setTime(7, 0)->format('Y-m-d H:i'),
            'check_out' => now()->subDays(2)->setTime(17, 0)->format('Y-m-d H:i'),
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('user_attendance', [
            'user_id'   => $this->conductor->id,
            'is_manual' => true,
        ]);
    }

    public function test_conductor_can_delete_manual_attendance(): void
    {
        $record = UserAttendance::create([
            'user_id'   => $this->conductor->id,
            'check_in'  => now()->subDays(2)->setTime(7, 0),
            'check_out' => now()->subDays(2)->setTime(17, 0),
            'status'    => 'completed',
            'is_manual' => true,
        ]);

        $this->actingAs($this->conductor)
            ->delete(route('attendance.manual.delete', $record->id))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('user_attendance', ['id' => $record->id]);
    }

    public function test_conductor_cannot_delete_regular_attendance(): void
    {
        $record = UserAttendance::create([
            'user_id'   => $this->conductor->id,
            'check_in'  => now()->subDays(2)->setTime(7, 0),
            'check_out' => now()->subDays(2)->setTime(17, 0),
            'status'    => 'completed',
            'is_manual' => false,
        ]);

        $this->actingAs($this->conductor)
            ->delete(route('attendance.manual.delete', $record->id))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('user_attendance', ['id' => $record->id]);
    }

    public function test_conductor_cannot_delete_another_users_manual_attendance(): void
    {
        $other = User::create([
            'name'      => 'Otro Conductor',
            'email'     => 'otro@reversso.com',
            'password'  => 'password123',
            'is_active' => true,
        ]);
        $other->assignRole(Role::where('name', 'conductor')->first());

        $record = UserAttendance::create([
            'user_id'   => $other->id,
            'check_in'  => now()->subDays(2)->setTime(7, 0),
            'check_out' => now()->subDays(2)->setTime(17, 0),
            'status'    => 'completed',
            'is_manual' => true,
        ]);

        $this->actingAs($this->conductor)
            ->delete(route('attendance.manual.delete', $record->id))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('user_attendance', ['id' => $record->id]);
    }

    // ------------------------------------------------------------------
    // Edición de jornadas
    // ------------------------------------------------------------------

    private function closedAttendance(int $daysAgo, array $extra = []): UserAttendance
    {
        return UserAttendance::create(array_merge([
            'user_id'   => $this->conductor->id,
            'check_in'  => now()->subDays($daysAgo)->setTime(7, 0),
            'check_out' => now()->subDays($daysAgo)->setTime(17, 0),
            'status'    => 'completed',
        ], $extra));
    }

    public function test_conductor_can_edit_recent_attendance(): void
    {
        $record = $this->closedAttendance(2);

        $this->actingAs($this->conductor)->put(route('attendance.update', $record->id), [
            'check_in'  => now()->subDays(2)->setTime(6, 30)->format('Y-m-d H:i'),
            'check_out' => now()->subDays(2)->setTime(18, 0)->format('Y-m-d H:i'),
        ])->assertSessionHas('success');

        $record->refresh();
        $this->assertSame('06:30', $record->check_in->format('H:i'));
        $this->assertSame('18:00', $record->check_out->format('H:i'));
        $this->assertNotNull($record->edited_at);
    }

    public function test_conductor_cannot_edit_attendance_older_than_window(): void
    {
        $record = $this->closedAttendance(UserAttendance::EDIT_WINDOW_DAYS + 2);

        $this->actingAs($this->conductor)->put(route('attendance.update', $record->id), [
            'check_in'  => now()->subDays(2)->setTime(6, 30)->format('Y-m-d H:i'),
            'check_out' => now()->subDays(2)->setTime(18, 0)->format('Y-m-d H:i'),
        ])->assertSessionHas('error');

        $this->assertNull($record->fresh()->edited_at);
    }

    public function test_edit_cannot_move_attendance_outside_window(): void
    {
        $record = $this->closedAttendance(2);

        $old = now()->subDays(UserAttendance::EDIT_WINDOW_DAYS + 3);
        $this->actingAs($this->conductor)->put(route('attendance.update', $record->id), [
            'check_in'  => $old->copy()->setTime(7, 0)->format('Y-m-d H:i'),
            'check_out' => $old->copy()->setTime(17, 0)->format('Y-m-d H:i'),
        ])->assertSessionHasErrors('check_in', null, 'editAttendance');

        $this->assertNull($record->fresh()->edited_at);
    }

    public function test_edit_rejects_overlap_with_other_attendance(): void
    {
        $this->closedAttendance(1);
        $record = $this->closedAttendance(2);

        $this->actingAs($this->conductor)->put(route('attendance.update', $record->id), [
            'check_in'  => now()->subDays(1)->setTime(8, 0)->format('Y-m-d H:i'),
            'check_out' => now()->subDays(1)->setTime(12, 0)->format('Y-m-d H:i'),
        ])->assertSessionHasErrors('check_in', null, 'editAttendance');
    }

    public function test_edit_allows_keeping_same_range(): void
    {
        $record = $this->closedAttendance(2);

        $this->actingAs($this->conductor)->put(route('attendance.update', $record->id), [
            'check_in'   => $record->check_in->format('Y-m-d H:i'),
            'check_out'  => $record->check_out->format('Y-m-d H:i'),
            'is_holiday' => '1',
        ])->assertSessionHas('success');

        $this->assertTrue((bool) $record->fresh()->is_holiday);
    }

    public function test_conductor_cannot_edit_another_users_attendance(): void
    {
        $other = User::create([
            'name' => 'Otro', 'email' => 'otro2@reversso.com', 'password' => 'password123', 'is_active' => true,
        ]);
        $other->assignRole(Role::where('name', 'conductor')->first());
        $record = UserAttendance::create([
            'user_id'   => $other->id,
            'check_in'  => now()->subDays(2)->setTime(7, 0),
            'check_out' => now()->subDays(2)->setTime(17, 0),
            'status'    => 'completed',
        ]);

        $this->actingAs($this->conductor)->put(route('attendance.update', $record->id), [
            'check_in'  => now()->subDays(2)->setTime(6, 0)->format('Y-m-d H:i'),
            'check_out' => now()->subDays(2)->setTime(17, 0)->format('Y-m-d H:i'),
        ])->assertSessionHas('error');

        $this->assertNull($record->fresh()->edited_at);
    }

    public function test_conductor_cannot_delete_manual_attendance_older_than_window(): void
    {
        $record = $this->closedAttendance(UserAttendance::EDIT_WINDOW_DAYS + 2, ['is_manual' => true]);

        $this->actingAs($this->conductor)
            ->delete(route('attendance.manual.delete', $record->id))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('user_attendance', ['id' => $record->id]);
    }

    // ------------------------------------------------------------------
    // Fase 1: doble toque, límites del registro manual
    // ------------------------------------------------------------------

    public function test_double_check_in_creates_only_one_active_shift(): void
    {
        $this->actingAs($this->conductor)->post(route('attendance.checkin'))->assertSessionHas('success');
        $this->actingAs($this->conductor)->post(route('attendance.checkin'))->assertSessionHas('error');

        $this->assertSame(1, UserAttendance::where('user_id', $this->conductor->id)->whereNull('check_out')->count());
    }

    public function test_manual_attendance_rejects_future_dates(): void
    {
        $this->actingAs($this->conductor)->post(route('attendance.manual'), [
            'check_in'  => now()->addDay()->setTime(7, 0)->format('Y-m-d H:i'),
            'check_out' => now()->addDay()->setTime(17, 0)->format('Y-m-d H:i'),
        ])->assertSessionHasErrors('check_in', null, 'manualAttendance');

        $this->assertSame(0, UserAttendance::count());
    }

    public function test_manual_attendance_rejects_dates_outside_window(): void
    {
        $old = now()->subDays(UserAttendance::EDIT_WINDOW_DAYS + 3);

        $this->actingAs($this->conductor)->post(route('attendance.manual'), [
            'check_in'  => $old->copy()->setTime(7, 0)->format('Y-m-d H:i'),
            'check_out' => $old->copy()->setTime(17, 0)->format('Y-m-d H:i'),
        ])->assertSessionHasErrors('check_in', null, 'manualAttendance');
    }

    public function test_manual_attendance_rejects_shifts_longer_than_max(): void
    {
        $this->actingAs($this->conductor)->post(route('attendance.manual'), [
            'check_in'  => now()->subDays(3)->setTime(4, 0)->format('Y-m-d H:i'),
            'check_out' => now()->subDays(3)->setTime(23, 30)->format('Y-m-d H:i'),
        ])->assertSessionHasErrors('check_out', null, 'manualAttendance');

        $this->assertSame(0, UserAttendance::count());
    }

    public function test_edit_rejects_shifts_longer_than_max(): void
    {
        $record = $this->closedAttendance(2);

        $this->actingAs($this->conductor)->put(route('attendance.update', $record->id), [
            'check_in'  => now()->subDays(2)->setTime(4, 0)->format('Y-m-d H:i'),
            'check_out' => now()->subDays(2)->setTime(23, 30)->format('Y-m-d H:i'),
        ])->assertSessionHasErrors('check_out', null, 'editAttendance');

        $this->assertNull($record->fresh()->edited_at);
    }

    public function test_long_but_real_shift_under_max_is_allowed(): void
    {
        // Caso real de producción: 06:25 a 23:10 (16 h 45 min)
        $record = $this->closedAttendance(2);

        $this->actingAs($this->conductor)->put(route('attendance.update', $record->id), [
            'check_in'  => now()->subDays(2)->setTime(6, 25)->format('Y-m-d H:i'),
            'check_out' => now()->subDays(2)->setTime(23, 10)->format('Y-m-d H:i'),
        ])->assertSessionHas('success');
    }

    // ------------------------------------------------------------------
    // Fase 2: jornada olvidada abierta
    // ------------------------------------------------------------------

    private function openShiftSince(Carbon $checkIn): UserAttendance
    {
        return UserAttendance::create([
            'user_id'  => $this->conductor->id,
            'check_in' => $checkIn,
            'status'   => 'active',
        ]);
    }

    public function test_stale_open_shift_requires_real_check_out_time(): void
    {
        $record = $this->openShiftSince(now()->subDays(3)->setTime(7, 0));

        // Sin hora: no la cierra "ahora" (serían ~3 días de horas extra)
        $this->actingAs($this->conductor)->post(route('attendance.checkout'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
        $this->assertNull($record->fresh()->check_out);

        // Con una hora real dentro del máximo: la cierra y queda marcada como editada
        $out = now()->subDays(3)->setTime(17, 30);
        $this->actingAs($this->conductor)->post(route('attendance.checkout'), [
            'check_out_at' => $out->format('Y-m-d H:i'),
        ])->assertSessionHas('success');

        $record->refresh();
        $this->assertSame($out->format('Y-m-d H:i'), $record->check_out->format('Y-m-d H:i'));
        $this->assertSame('completed', $record->status);
        $this->assertNotNull($record->edited_at);
    }

    public function test_stale_open_shift_rejects_check_out_beyond_max_length(): void
    {
        $record = $this->openShiftSince(now()->subDays(3)->setTime(7, 0));

        $this->actingAs($this->conductor)->post(route('attendance.checkout'), [
            'check_out_at' => now()->subDays(2)->setTime(7, 0)->format('Y-m-d H:i'), // 24 h
        ])->assertSessionHas('error');

        $this->assertNull($record->fresh()->check_out);
    }

    public function test_dashboard_shows_forgotten_shift_form(): void
    {
        $this->openShiftSince(now()->subDays(2)->setTime(7, 0));

        $this->actingAs($this->conductor)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('¿Olvidaste marcar salida?')
            ->assertSee('name="check_out_at"', false);
    }
}

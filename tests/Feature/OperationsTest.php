<?php

namespace Tests\Feature;

use App\Common\Support\DateInput;
use App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance;
use App\Modules\Users\Infrastructure\Models\Role;
use App\Modules\Users\Infrastructure\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $conductor;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::create(['name' => 'admin', 'display_name' => 'Administrador', 'description' => 'Admin']);
        $conductorRole = Role::create(['name' => 'conductor', 'display_name' => 'Conductor', 'description' => 'Driver']);

        $this->admin = User::create(['name' => 'Admin', 'email' => 'a@test.com', 'password' => 'password123', 'is_active' => true]);
        $this->admin->assignRole($adminRole);
        $this->conductor = User::create(['name' => 'Jeff', 'email' => 'j@test.com', 'password' => 'password123', 'is_active' => true]);
        $this->conductor->assignRole($conductorRole);
    }

    public function test_any_attendance_change_invalidates_overtime_cache(): void
    {
        $key = "overtime_version:{$this->conductor->id}";
        $v0 = (int) Cache::get($key, 0);

        $a = UserAttendance::create(['user_id' => $this->conductor->id, 'check_in' => now()->subHours(3), 'status' => 'active']);
        $v1 = (int) Cache::get($key, 0);
        $this->assertGreaterThan($v0, $v1);

        $a->update(['check_out' => now(), 'status' => 'completed']);
        $v2 = (int) Cache::get($key, 0);
        $this->assertGreaterThan($v1, $v2);

        $a->delete();
        $this->assertGreaterThan($v2, (int) Cache::get($key, 0));
    }

    public function test_invalid_dates_in_url_do_not_break_pages(): void
    {
        $this->actingAs($this->admin)->get('/logistics?from=abc&to=2026-99-99')->assertOk();
        $this->actingAs($this->admin)->get('/attendance/report?from=xx&user_id=zz')->assertOk();
        $this->actingAs($this->admin)->get('/logistics/export/tracking?from=nope')->assertOk();
        $this->actingAs($this->conductor)->get('/logistics?from=2026-02-31')->assertOk();
        $this->actingAs($this->conductor)->get('/attendance/my-history?from=hola')->assertOk();
    }

    public function test_date_input_helper(): void
    {
        $this->assertSame('2026-11-27', DateInput::date('2026-11-27', '2000-01-01'));
        $this->assertSame('2000-01-01', DateInput::date('2026-02-31', '2000-01-01'));
        $this->assertSame('2000-01-01', DateInput::date(['x'], '2000-01-01'));
        $this->assertSame('2000-01-01', DateInput::date("2026-11-27' OR 1=1", '2000-01-01'));
    }

    public function test_my_history_page_shows_totals(): void
    {
        UserAttendance::create([
            'user_id' => $this->conductor->id, 'status' => 'completed',
            'check_in' => now()->subDays(1)->setTime(7, 0), 'check_out' => now()->subDays(1)->setTime(16, 30),
        ]);

        $this->actingAs($this->conductor)->get(route('attendance.my-history', [
            'from' => now()->subDays(3)->toDateString(), 'to' => now()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Editar Jornada')
            ->assertSee('1 jornadas en el rango');
    }

    public function test_soft_deleted_open_shift_does_not_allow_starting_trips(): void
    {
        $a = UserAttendance::create(['user_id' => $this->conductor->id, 'check_in' => now()->subHour(), 'status' => 'active']);
        $a->delete();

        $this->actingAs($this->conductor)->post(route('logistics.start'), [
            'vehicle_plate' => 'ABC123', 'origin' => 'Oficina', 'start_odometer' => 10,
        ])->assertSessionHasErrors('attendance', null, 'startTrip');
    }

    public function test_prune_command_removes_expired_cache_and_old_sessions(): void
    {
        config(['session.driver' => 'database', 'session.lifetime' => 120]);

        DB::table('cache')->insert([
            ['key' => 'viejo', 'value' => 'x', 'expiration' => now()->subDay()->getTimestamp()],
            ['key' => 'vigente', 'value' => 'x', 'expiration' => now()->addDay()->getTimestamp()],
        ]);
        DB::table('sessions')->insert([
            ['id' => 'vieja', 'user_id' => null, 'ip_address' => null, 'user_agent' => null, 'payload' => '', 'last_activity' => now()->subDays(2)->getTimestamp()],
            ['id' => 'activa', 'user_id' => null, 'ip_address' => null, 'user_agent' => null, 'payload' => '', 'last_activity' => now()->getTimestamp()],
        ]);

        $this->artisan('maintenance:prune')->assertSuccessful();

        $this->assertDatabaseMissing('cache', ['key' => 'viejo']);
        $this->assertDatabaseHas('cache', ['key' => 'vigente']);
        $this->assertDatabaseMissing('sessions', ['id' => 'vieja']);
        $this->assertDatabaseHas('sessions', ['id' => 'activa']);
    }

    public function test_backup_command_refuses_non_mysql_connection(): void
    {
        // En tests la base es SQLite: el comando debe fallar con mensaje, sin romper nada
        $this->artisan('backup:database')->assertFailed();
    }

    public function test_scheduled_tasks_are_registered(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('backup:database')
            ->expectsOutputToContain('maintenance:prune')
            ->assertSuccessful();
    }
}

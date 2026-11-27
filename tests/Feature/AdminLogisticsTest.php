<?php

namespace Tests\Feature;

use App\Modules\Logistics\Attendance\Infrastructure\Models\UserAttendance;
use App\Modules\Users\Infrastructure\Models\Role;
use App\Modules\Users\Infrastructure\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLogisticsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $conductor;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::create(['name' => 'admin', 'display_name' => 'Administrador', 'description' => 'Admin']);
        $conductorRole = Role::create(['name' => 'conductor', 'display_name' => 'Conductor', 'description' => 'Driver']);

        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'admin@test.com', 'password' => 'password123', 'is_active' => true,
        ]);
        $this->admin->assignRole($adminRole);

        $this->conductor = User::create([
            'name' => 'Conductor Olvidadizo', 'email' => 'c@test.com', 'password' => 'password123', 'is_active' => true,
        ]);
        $this->conductor->assignRole($conductorRole);
    }

    public function test_admin_sees_open_shift_from_previous_day_with_alert(): void
    {
        UserAttendance::create([
            'user_id'  => $this->conductor->id,
            'check_in' => now()->subDays(2)->setTime(7, 0),
            'status'   => 'active',
        ]);

        $this->actingAs($this->admin)->get(route('logistics.index'))
            ->assertOk()
            ->assertSee('Conductor Olvidadizo')
            ->assertSee('Abierta hace');
    }

    public function test_admin_logistics_defaults_to_current_month(): void
    {
        $this->actingAs($this->admin)->get(route('logistics.index'))
            ->assertOk()
            ->assertSee('value="' . now()->startOfMonth()->toDateString() . '"', false);
    }
}

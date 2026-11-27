<?php

namespace Tests\Feature;

use App\Modules\Users\Infrastructure\Models\Role;
use App\Modules\Users\Infrastructure\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SecurityTest extends TestCase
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
            'name' => 'Conductor', 'email' => 'conductor@test.com', 'password' => 'password123', 'is_active' => true,
        ]);
        $this->conductor->assignRole($conductorRole);
    }

    public function test_api_routes_no_longer_exist(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Intruso', 'email' => 'x@x.com', 'password' => 'password123', 'role' => 'admin',
        ])->assertNotFound();

        $this->postJson('/api/v1/auth/login', ['email' => 'admin@test.com', 'password' => 'password123'])
            ->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'x@x.com']);
    }

    public function test_cache_clear_script_is_not_in_public(): void
    {
        $this->assertFileDoesNotExist(public_path('artisan-clear.php'));
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'admin@test.com', 'password' => 'mala']);
        }

        $this->post('/login', ['email' => 'admin@test.com', 'password' => 'password123'])
            ->assertStatus(429);
    }

    public function test_logout_requires_post(): void
    {
        $this->actingAs($this->conductor)->get('/logout')->assertStatus(405);
        $this->assertAuthenticated();
    }

    public function test_deactivated_user_with_open_session_is_logged_out(): void
    {
        $this->actingAs($this->conductor);
        $this->conductor->update(['is_active' => false]);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_deactivating_user_rotates_remember_token_and_deletes_sessions(): void
    {
        $this->conductor->forceFill(['remember_token' => 'token-viejo'])->save();

        config(['session.driver' => 'database']);

        DB::table('sessions')->insert([
            'id' => 'sesion-abierta', 'user_id' => $this->conductor->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'test', 'payload' => '', 'last_activity' => time(),
        ]);

        $this->actingAs($this->admin)
            ->post(route('users.toggle-active', $this->conductor->id))
            ->assertSessionHas('success');

        $this->conductor->refresh();
        $this->assertFalse((bool) $this->conductor->is_active);
        $this->assertNotSame('token-viejo', $this->conductor->remember_token);

        $this->assertDatabaseMissing('sessions', ['id' => 'sesion-abierta']);
    }
}

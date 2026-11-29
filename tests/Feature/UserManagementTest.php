<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_user_management_page(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/users')
            ->assertOk()
            ->assertSee('Manajemen User');
    }

    public function test_non_admin_cannot_access_user_management(): void
    {
        $kasir = User::factory()->kasir()->create();
        $dapur = User::factory()->dapur()->create();

        $this->actingAs($kasir)->get('/users')->assertForbidden();
        $this->actingAs($dapur)->get('/users')->assertForbidden();
    }

    public function test_admin_can_create_user(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/users', [
            'name' => 'Kasir Baru',
            'email' => 'kasirbaru@example.com',
            'role' => 'kasir',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/users');
        $this->assertDatabaseHas('users', [
            'email' => 'kasirbaru@example.com',
            'role' => 'kasir',
        ]);
    }

    public function test_admin_can_update_user_role_and_password(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->kasir()->create(['email' => 'u1@example.com']);

        $response = $this->actingAs($admin)->put("/users/{$user->id}", [
            'name' => 'User Updated',
            'email' => 'u1@example.com',
            'role' => 'dapur',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertRedirect('/users');
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'User Updated',
            'role' => 'dapur',
        ]);
    }

    public function test_admin_cannot_delete_self_or_last_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete("/users/{$admin->id}")
            ->assertRedirect('/users')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_can_deactivate_and_activate_user(): void
    {
        $admin = User::factory()->admin()->create();
        $kasir = User::factory()->kasir()->create(['is_active' => true]);

        $this->actingAs($admin)->put("/users/{$kasir->id}", [
            'name' => $kasir->name,
            'email' => $kasir->email,
            'role' => 'kasir',
            'is_active' => 0,
        ])->assertRedirect('/users');

        $this->assertFalse($kasir->fresh()->is_active);

        $this->actingAs($admin)->put("/users/{$kasir->id}", [
            'name' => $kasir->name,
            'email' => $kasir->email,
            'role' => 'kasir',
            'is_active' => 1,
        ])->assertRedirect('/users');

        $this->assertTrue($kasir->fresh()->is_active);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->kasir()->create([
            'email' => 'inactive@example.com',
            'is_active' => false,
        ]);

        $response = $this->post('/login', [
            'email' => 'inactive@example.com',
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_admin_cannot_deactivate_self_or_last_active_admin(): void
    {
        $admin = User::factory()->admin()->create(['is_active' => true]);

        $this->actingAs($admin)->put("/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'admin',
            'is_active' => 0,
        ])->assertRedirect('/users')->assertSessionHas('error');

        $this->assertTrue($admin->fresh()->is_active);
    }
}

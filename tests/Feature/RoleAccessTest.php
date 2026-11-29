<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_management_pages(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/kasir')->assertOk();
        $this->actingAs($admin)->get('/dapur')->assertOk();
        $this->actingAs($admin)->get('/produk-kategori')->assertOk();
        $this->actingAs($admin)->get('/riwayat-transaksi')->assertOk();
        $this->actingAs($admin)->get('/shift')->assertOk();
    }

    public function test_kasir_cannot_access_admin_management_pages(): void
    {
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)->get('/dashboard')->assertOk();
        $this->actingAs($kasir)->get('/kasir')->assertOk();
        $this->actingAs($kasir)->get('/dapur')->assertOk();
        $this->actingAs($kasir)->get('/riwayat-transaksi')->assertOk();
        $this->actingAs($kasir)->get('/shift')->assertOk();

        $this->actingAs($kasir)->get('/produk-kategori')->assertForbidden();
        $this->actingAs($kasir)->post('/kategori', ['name' => 'X'])->assertForbidden();
        $this->actingAs($kasir)->patch('/profile/settings', [])->assertForbidden();
        $this->actingAs($kasir)->patch('/profile/payment-mode', ['mode' => 'manual'])->assertForbidden();
    }

    public function test_dapur_only_can_access_dapur_and_profile(): void
    {
        $dapur = User::factory()->dapur()->create();

        $this->actingAs($dapur)->get('/dapur')->assertOk();
        $this->actingAs($dapur)->get('/profile')->assertOk();

        $this->actingAs($dapur)->get('/dashboard')->assertForbidden();
        $this->actingAs($dapur)->get('/kasir')->assertForbidden();
        $this->actingAs($dapur)->get('/produk-kategori')->assertForbidden();
        $this->actingAs($dapur)->get('/riwayat-transaksi')->assertForbidden();
        $this->actingAs($dapur)->get('/shift')->assertForbidden();
    }
}

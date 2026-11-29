<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosAndSidebarPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_access_dashboard()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Dashboard');
        $response->assertSee('Pendapatan Hari Ini');
    }

    public function test_authenticated_user_can_access_kasir()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/kasir');

        $response->assertStatus(200);
        $response->assertSee('Menu Categories');
        $response->assertSee('Ordered Menus');
    }

    public function test_authenticated_user_can_access_layar_dapur()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dapur');

        $response->assertStatus(200);
        $response->assertSee('Layar Dapur');
        $response->assertSee('Menunggu');
    }

    public function test_authenticated_user_can_access_produk_dan_kategori()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/produk-kategori');

        $response->assertStatus(200);
        $response->assertSee('Produk & Kategori');
        $response->assertSee('Tambah Menu Baru');
    }

    public function test_authenticated_user_can_access_riwayat_transaksi()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/riwayat-transaksi');

        $response->assertStatus(200);
        $response->assertSee('Orders');
        $response->assertSee('Confirmed');
    }

    public function test_authenticated_user_can_create_and_delete_category()
    {
        $user = User::factory()->create();

        $catName = 'KategoriTest_' . uniqid();
        $response = $this->actingAs($user)->post('/kategori', [
            'name' => $catName,
        ]);

        $response->assertRedirect('/produk-kategori');
        $this->assertDatabaseHas('categories', ['name' => $catName]);

        $category = Category::where('name', $catName)->first();
        $deleteResponse = $this->actingAs($user)->delete('/kategori/' . $category->id);
        $deleteResponse->assertRedirect('/produk-kategori');
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }
}

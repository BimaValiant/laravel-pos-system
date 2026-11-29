<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_laporan(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/laporan')
            ->assertOk()
            ->assertSee('Laporan Penjualan');
    }

    public function test_kasir_can_access_laporan_but_dapur_cannot(): void
    {
        $kasir = User::factory()->kasir()->create();
        $dapur = User::factory()->dapur()->create();

        $this->actingAs($kasir)->get('/laporan')->assertOk();
        $this->actingAs($dapur)->get('/laporan')->assertForbidden();
    }

    public function test_laporan_export_returns_csv(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/laporan/export');

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
    }

    public function test_laporan_shows_transactions_in_period(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::create(['name' => 'Laporan']);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Menu Laporan', 'price' => 10000, 'stock' => 10]);

        $this->actingAs($admin)->postJson('/kasir', [
            'items' => [['id' => $product->id, 'qty' => 1]],
            'paid_amount' => 20000,
            'metode_pembayaran' => 'Tunai',
        ])->assertOk();

        $today = now(config('app.local_timezone', 'Asia/Jakarta'))->toDateString();
        $this->actingAs($admin)
            ->get('/laporan?start_date=' . $today . '&end_date=' . $today)
            ->assertOk()
            ->assertSee('Menu Laporan');
    }
}

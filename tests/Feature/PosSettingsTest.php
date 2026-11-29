<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\PosCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function validSettings(array $overrides = []): array
    {
        return array_merge([
            'tax_percent' => 5,
            'discount_tier_1_min' => 20000,
            'discount_tier_1_percent' => 20,
            'discount_tier_2_min' => 80000,
            'discount_tier_2_percent' => 25,
        ], $overrides);
    }

    private function makeProduct(int $price = 20000): Product
    {
        $category = Category::create(['name' => 'Pengaturan']);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Menu Uji Pengaturan',
            'price' => $price,
            'stock' => 20,
        ]);
    }

    public function test_profile_page_menampilkan_pengaturan_diskon_dan_pajak(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/profile');

        $response->assertOk();
        $response->assertSee('Pengaturan Diskon & Pajak', false);
        $response->assertSee('name="tax_percent"', false);
        $response->assertSee('name="discount_tier_1_min"', false);
        $response->assertSee('name="discount_tier_2_percent"', false);
        $response->assertSee('10% / 15%');
        $response->assertSee('PPN 10%');
    }

    public function test_pengaturan_bisa_diubah_dari_profil(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->patch('/profile/settings', $this->validSettings());

        $response->assertSessionHasNoErrors();
        $response->assertRedirect('/profile');

        $this->assertDatabaseHas('settings', ['key' => 'tax_percent', 'value' => '5']);
        $this->assertDatabaseHas('settings', ['key' => 'discount_tier_1_min', 'value' => '20000']);
        $this->assertDatabaseHas('settings', ['key' => 'discount_tier_2_percent', 'value' => '25']);

        $result = app(PosCalculatorService::class)->calculate(100000);

        $this->assertEquals(25, $result['discount_percent']);
        $this->assertEquals(25000, $result['discount_amount']);
        $this->assertEquals(5, $result['tax_percent']);
        $this->assertEquals(3750, $result['tax_amount']);
        $this->assertEquals(78750, $result['total_amount']);
    }

    public function test_pengaturan_dipakai_saat_transaksi_kasir_dibuat(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct();

        $this->actingAs($user)->patch('/profile/settings', $this->validSettings([
            'tax_percent' => 0,
            'discount_tier_1_percent' => 0,
            'discount_tier_2_percent' => 0,
        ]))->assertSessionHasNoErrors();

        $response = $this->actingAs($user)->postJson('/kasir', [
            'items' => [['id' => $product->id, 'qty' => 2]],
            'paid_amount' => 40000,
            'metode_pembayaran' => 'Tunai',
        ]);

        $response->assertOk()->assertJson(['success' => true]);

        $transaction = Transaction::firstOrFail();

        $this->assertEquals(40000, $transaction->total_amount);
        $this->assertEquals(0, $transaction->discount);
        $this->assertEquals(0, $transaction->tax);
        $this->assertEquals(0, $transaction->discount_percent);
        $this->assertEquals(0, $transaction->tax_percent);
        $this->assertEquals(18, $product->fresh()->stock);
    }

    public function test_pengaturan_tidak_valid_ditolak(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/profile/settings', $this->validSettings([
                'tax_percent' => 150,
                'discount_tier_2_min' => 20000,
            ]))
            ->assertSessionHasErrors(['tax_percent', 'discount_tier_2_min']);

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_pengaturan_bisa_dikembalikan_ke_default(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile/settings', $this->validSettings())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('settings', 5);

        $this->actingAs($user)->post('/profile/settings/reset')
            ->assertRedirect('/profile')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('settings', 0);

        $result = app(PosCalculatorService::class)->calculate(100000);

        $this->assertEquals(15, $result['discount_percent']);
        $this->assertEquals(10, $result['tax_percent']);
        $this->assertEquals(93500, $result['total_amount']);
    }

    public function test_halaman_kasir_dan_dashboard_menampilkan_pengaturan_terbaru(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile/settings', $this->validSettings([
            'tax_percent' => 7.5,
        ]))->assertSessionHasNoErrors();

        $kasir = $this->actingAs($user)->get('/kasir');

        $kasir->assertOk()->assertViewHas('settings', function ($settings) {
            return (float) $settings['tax_percent'] === 7.5;
        });
        $kasir->assertSee('Pajak Restoran (7,5%)');

        $dashboard = $this->actingAs($user)->get('/dashboard');

        $dashboard->assertOk()->assertSee('PPN 7,5%');
        $dashboard->assertSee('Diskon 20%');
        $dashboard->assertSee('Diskon 25%');
    }

    public function test_struk_menampilkan_persentase_yang_dipakai_transaksi(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(20000);

        $this->actingAs($user)->patch('/profile/settings', $this->validSettings())
            ->assertSessionHasNoErrors();

        $this->actingAs($user)->postJson('/kasir', [
            'items' => [['id' => $product->id, 'qty' => 5]],
            'paid_amount' => 100000,
            'metode_pembayaran' => 'Tunai',
        ])->assertOk();

        $transaction = Transaction::firstOrFail();

        $this->actingAs($user)->get('/riwayat-transaksi/' . $transaction->id)
            ->assertOk()
            ->assertSee('PB1 / Pajak (5%)')
            ->assertSee('Diskon (25%)');

        // Ubah aturan; struk transaksi lama tetap memakai angka saat transaksi dibuat.
        $this->actingAs($user)->patch('/profile/settings', $this->validSettings([
            'tax_percent' => 11,
        ]))->assertSessionHasNoErrors();

        $this->actingAs($user)->get('/riwayat-transaksi/' . $transaction->id)
            ->assertOk()
            ->assertSee('PB1 / Pajak (5%)')
            ->assertDontSee('PB1 / Pajak (11%)');
    }
}

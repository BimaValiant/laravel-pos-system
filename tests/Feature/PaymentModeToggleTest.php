<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\MidtransService;
use App\Services\PosSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentModeToggleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'midtrans.client_key' => 'SB-Mid-client-toggle-test',
            'midtrans.server_key' => 'SB-Mid-server-toggle-test',
            'midtrans.is_production' => false,
        ]);
    }

    private function makeProduct(int $price = 20000, int $stock = 20): Product
    {
        $category = Category::create(['name' => 'Mode Pembayaran']);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Menu Uji Mode Pembayaran',
            'price' => $price,
            'stock' => $stock,
        ]);
    }

    public function test_default_mode_menggunakan_midtrans_saat_kredensial_terisi(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/kasir');

        $response->assertOk()
            ->assertViewHas('midtransConfigured', true)
            ->assertViewHas('midtransEnabled', true)
            ->assertSee('Mode Pembayaran')
            ->assertSee('QRIS Dinamis (Midtrans)');

        $this->assertTrue(app(MidtransService::class)->isEnabled(app(PosSettingService::class)));
    }

    public function test_kasir_bisa_switch_ke_manual_tanpa_mengubah_env(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/kasir/payment-mode', ['mode' => 'manual']);

        $response->assertOk()->assertJson([
            'success' => true,
            'mode' => 'manual',
            'midtransEnabled' => false,
        ]);

        $this->assertDatabaseHas('settings', [
            'key' => 'payment_mode',
            'value' => 'manual',
        ]);

        $kasir = $this->actingAs($user)->get('/kasir');

        $kasir->assertOk()
            ->assertViewHas('midtransEnabled', false)
            ->assertSee('Scan QRIS Toko')
            ->assertSee('Nomor Rekening Toko')
            ->assertSee('Manual (Fallback)');

        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertSee('Manual (QRIS/Rekening)');
    }

    public function test_kasir_bisa_switch_kembali_ke_midtrans(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/kasir/payment-mode', ['mode' => 'manual'])
            ->assertOk();

        $response = $this->actingAs($user)->postJson('/kasir/payment-mode', ['mode' => 'midtrans']);

        $response->assertOk()->assertJson([
            'success' => true,
            'mode' => 'midtrans',
            'midtransEnabled' => true,
        ]);

        $this->assertDatabaseHas('settings', [
            'key' => 'payment_mode',
            'value' => 'midtrans',
        ]);

        $this->actingAs($user)->get('/kasir')
            ->assertViewHas('midtransEnabled', true);
    }

    public function test_profil_bisa_mengubah_mode_pembayaran(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile/payment-mode', ['mode' => 'manual'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertSee('Mode Manual aktif')
            ->assertSee('Manual (QRIS/Rekening)');

        $this->actingAs($user)->patch('/profile/payment-mode', ['mode' => 'midtrans'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');
    }

    public function test_mode_manual_menolak_pembuatan_tagihan_midtrans(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct();

        Http::fake();

        $this->actingAs($user)->postJson('/kasir/payment-mode', ['mode' => 'manual'])
            ->assertOk();

        $response = $this->actingAs($user)->postJson('/kasir/midtrans/create', [
            'items' => [['id' => $product->id, 'qty' => 1]],
            'method' => 'QRIS',
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertDatabaseCount('payments', 0);
        Http::assertNothingSent();
    }

    public function test_mode_manual_tetap_bisa_menyimpan_transaksi_qris(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct();

        $this->actingAs($user)->postJson('/kasir/payment-mode', ['mode' => 'manual'])
            ->assertOk();

        $response = $this->actingAs($user)->postJson('/kasir', [
            'items' => [['id' => $product->id, 'qty' => 2]],
            'paid_amount' => 100000,
            'metode_pembayaran' => 'QRIS',
        ]);

        $response->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('transactions', [
            'metode_pembayaran' => 'QRIS',
            'user_id' => $user->id,
        ]);
        $this->assertEquals(18, $product->fresh()->stock);
    }

    public function test_mode_midtrans_ditolak_bila_kredensial_kosong(): void
    {
        config([
            'midtrans.client_key' => null,
            'midtrans.server_key' => null,
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/kasir/payment-mode', ['mode' => 'midtrans'])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->actingAs($user)->patch('/profile/payment-mode', ['mode' => 'midtrans'])
            ->assertSessionHasErrors('payment_mode');

        $this->assertDatabaseCount('settings', 0);

        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertSee('Belum diisi');
    }

    public function test_reset_pengaturan_angka_tidak_mengubah_mode_pembayaran(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/kasir/payment-mode', ['mode' => 'manual'])
            ->assertOk();

        $this->actingAs($user)->post('/profile/settings/reset')
            ->assertRedirect('/profile')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('settings', [
            'key' => 'payment_mode',
            'value' => 'manual',
        ]);

        $this->actingAs($user)->get('/kasir')
            ->assertViewHas('midtransEnabled', false);
    }
}

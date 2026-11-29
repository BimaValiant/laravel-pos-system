<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class MultiPaymentMethodTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Simpan isi QRIS asli agar test upload tidak menimpa file toko secara permanen.
     */
    private ?string $qrisBackup = null;

    protected function setUp(): void
    {
        parent::setUp();

        $path = public_path('images/qris.png');
        $this->qrisBackup = is_file($path) ? file_get_contents($path) : null;
    }

    protected function tearDown(): void
    {
        $path = public_path('images/qris.png');

        if ($this->qrisBackup !== null) {
            file_put_contents($path, $this->qrisBackup);
        } elseif (is_file($path)) {
            @unlink($path);
        }

        parent::tearDown();
    }

    public function test_pos_can_store_transaction_with_qris()
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Makanan']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Nasi Goreng Spesial',
            'price' => 25000,
            'stock' => 10,
        ]);

        $response = $this->actingAs($user)->postJson('/kasir', [
            'items' => [
                ['id' => $product->id, 'qty' => 2],
            ],
            'paid_amount' => 50000 + 5000, // 50.000 - 10% diskon + 10% tax = 49.500 or so
            'order_type' => 'Dine In',
            'customer_name' => 'Tamu QRIS',
            'payment_method' => 'QRIS',
            'metode_pembayaran' => 'QRIS',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('transactions', [
            'customer_name' => 'Tamu QRIS',
            'metode_pembayaran' => 'QRIS',
            'payment_method' => 'QRIS',
        ]);
    }

    public function test_pos_can_store_transaction_with_debit_transfer()
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Minuman']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Jus Alpukat',
            'price' => 20000,
            'stock' => 10,
        ]);

        $response = $this->actingAs($user)->postJson('/kasir', [
            'items' => [
                ['id' => $product->id, 'qty' => 1],
            ],
            'paid_amount' => 22000,
            'order_type' => 'Take Away',
            'customer_name' => 'Tamu Debit',
            'payment_method' => 'Debit/Transfer',
            'metode_pembayaran' => 'Debit/Transfer',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('transactions', [
            'customer_name' => 'Tamu Debit',
            'metode_pembayaran' => 'Debit/Transfer',
        ]);
    }

    public function test_qris_upload_stores_file_to_public_images()
    {
        $user = User::factory()->create();

        $content = file_get_contents(public_path('images/qris_dummy.png'));
        $file = UploadedFile::fake()->createWithContent('my_qris.png', $content);

        $response = $this->actingAs($user)->postJson('/kasir/upload-qris', [
            'qris_image' => $file,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertFileExists(public_path('images/qris.png'));
    }

    public function test_kasir_page_shows_three_payment_method_tabs()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/kasir');

        $response->assertStatus(200);
        $response->assertSee('Metode Pembayaran');
        $response->assertSee('Tunai');
        $response->assertSee('QRIS');
        $response->assertSee('Debit/Transfer');
    }

    public function test_kasir_warns_when_qris_is_still_dummy()
    {
        // Pastikan skenario manual walau kredensial Midtrans terisi di .env.
        config([
            'midtrans.client_key' => null,
            'midtrans.server_key' => null,
        ]);

        file_put_contents(
            public_path('images/qris.png'),
            file_get_contents(public_path('images/qris_dummy.png'))
        );

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/kasir');

        $response->assertStatus(200);
        $response->assertSee('QRIS toko belum diunggah');
    }

    public function test_profile_page_has_qris_upload_form()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/profile');

        $response->assertStatus(200);
        $response->assertSee('QRIS Toko');
        $response->assertSee('qris_image');
        $response->assertSee(route('profile.upload-qris'));
    }

    public function test_profile_can_upload_qris_to_public_images()
    {
        $user = User::factory()->create();

        $content = file_get_contents(public_path('images/qris_dummy.png'));
        $file = UploadedFile::fake()->createWithContent('toko_qris.png', $content);

        $response = $this->actingAs($user)->post('/profile/qris', [
            'qris_image' => $file,
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('qris_status');
        $this->assertFileExists(public_path('images/qris.png'));
    }

    public function test_receipt_displays_metode_pembayaran()
    {
        $user = User::factory()->create();

        $trx = Transaction::create([
            'invoice_number' => 'INV-TEST-RECEIPT-QRIS',
            'user_id' => $user->id,
            'order_type' => 'Dine In',
            'payment_method' => 'QRIS',
            'metode_pembayaran' => 'QRIS',
            'status' => 'Completed',
            'status_dapur' => 'menunggu',
            'subtotal' => 50000,
            'discount' => 0,
            'tax' => 5000,
            'total_amount' => 55000,
            'paid_amount' => 55000,
            'change_amount' => 0,
        ]);

        $response = $this->actingAs($user)->get("/riwayat-transaksi/{$trx->id}");

        $response->assertStatus(200);
        $response->assertSee('Metode Bayar');
        $response->assertSee('QRIS');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-Mid-server-test-key';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'midtrans.client_key' => 'SB-Mid-client-test-key',
            'midtrans.server_key' => self::SERVER_KEY,
            'midtrans.is_production' => false,
        ]);
    }

    public function test_create_qris_payment_returns_snap_token(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(price: 25000, stock: 10);

        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-abc',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-abc',
            ], 201),
        ]);

        $response = $this->actingAs($user)->postJson('/kasir/midtrans/create', [
            'items' => [['id' => $product->id, 'qty' => 2]],
            'method' => 'QRIS',
            'order_type' => 'Dine In',
            'customer_name' => 'Tamu Midtrans',
            'table_number' => 'Meja 02',
            'notes' => 'Pedas',
        ]);

        $response->assertOk()->assertJson([
            'success' => true,
            'snap_token' => 'snap-token-abc',
            'method' => 'QRIS',
        ]);

        $this->assertDatabaseHas('payments', [
            'method' => 'QRIS',
            'status' => Payment::STATUS_PENDING,
            'amount' => 49500,
        ]);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request['enabled_payments'] === ['other_qris']
                && $request['transaction_details']['gross_amount'] === 49500;
        });
    }

    public function test_create_transfer_payment_uses_bank_transfer_channel(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(price: 20000, stock: 5);

        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-va',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-va',
            ], 201),
        ]);

        $response = $this->actingAs($user)->postJson('/kasir/midtrans/create', [
            'items' => [['id' => $product->id, 'qty' => 1]],
            'method' => 'Debit/Transfer',
        ]);

        $response->assertOk()->assertJson(['success' => true, 'method' => 'Debit/Transfer']);

        Http::assertSent(function ($request) {
            return $request['enabled_payments'] === ['bank_transfer'];
        });
    }

    public function test_status_settlement_finalizes_transaction_once(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(price: 20000, stock: 10);
        $payment = $this->makePayment($user, $product, 'POS-TEST-STATUS', 22000);

        Http::fake([
            'api.sandbox.midtrans.com/v2/POS-TEST-STATUS/status' => Http::response([
                'transaction_status' => 'settlement',
                'status_code' => '200',
                'gross_amount' => '22000.00',
                'transaction_id' => 'midtrx-status-1',
                'payment_type' => 'qris',
                'fraud_status' => 'accept',
            ], 200),
        ]);

        $first = $this->actingAs($user)->getJson('/kasir/midtrans/POS-TEST-STATUS/status');

        $first->assertOk()->assertJson([
            'success' => true,
            'paid' => true,
            'status' => Payment::STATUS_PAID,
        ]);

        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseHas('transactions', [
            'customer_name' => 'Tamu Status',
            'metode_pembayaran' => 'QRIS',
            'total_amount' => 22000,
        ]);
        $this->assertDatabaseHas('payments', [
            'order_id' => 'POS-TEST-STATUS',
            'status' => Payment::STATUS_PAID,
            'midtrans_transaction_id' => 'midtrx-status-1',
        ]);
        $this->assertEquals(9, $product->fresh()->stock);

        // Panggilan kedua tidak boleh membuat transaksi/stock berkurang lagi.
        $second = $this->actingAs($user)->getJson('/kasir/midtrans/POS-TEST-STATUS/status');
        $second->assertOk()->assertJson(['paid' => true]);

        $this->assertDatabaseCount('transactions', 1);
        $this->assertEquals(9, $product->fresh()->stock);
    }

    public function test_status_pending_does_not_create_transaction(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(price: 20000, stock: 10);
        $this->makePayment($user, $product, 'POS-TEST-PENDING', 22000);

        Http::fake([
            'api.sandbox.midtrans.com/v2/POS-TEST-PENDING/status' => Http::response([
                'transaction_status' => 'pending',
                'status_code' => '201',
                'gross_amount' => '22000.00',
                'transaction_id' => 'midtrx-pending',
                'payment_type' => 'bank_transfer',
            ], 200),
        ]);

        $response = $this->actingAs($user)->getJson('/kasir/midtrans/POS-TEST-PENDING/status');

        $response->assertOk()->assertJson([
            'success' => true,
            'paid' => false,
            'status' => Payment::STATUS_PENDING,
        ]);

        $this->assertDatabaseCount('transactions', 0);
        $this->assertEquals(10, $product->fresh()->stock);
    }

    public function test_status_with_mismatched_amount_is_rejected(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(price: 20000, stock: 10);
        $this->makePayment($user, $product, 'POS-TEST-MISMATCH', 22000);

        Http::fake([
            'api.sandbox.midtrans.com/v2/POS-TEST-MISMATCH/status' => Http::response([
                'transaction_status' => 'settlement',
                'status_code' => '200',
                'gross_amount' => '1000.00',
                'transaction_id' => 'midtrx-mismatch',
                'payment_type' => 'qris',
            ], 200),
        ]);

        $response = $this->actingAs($user)->getJson('/kasir/midtrans/POS-TEST-MISMATCH/status');

        $response->assertStatus(422);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertEquals(10, $product->fresh()->stock);
    }

    public function test_webhook_with_valid_signature_finalizes_payment(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(price: 20000, stock: 10);
        $this->makePayment($user, $product, 'POS-TEST-HOOK', 22000);

        $payload = [
            'order_id' => 'POS-TEST-HOOK',
            'status_code' => '200',
            'gross_amount' => '22000.00',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => 'midtrx-hook',
            'payment_type' => 'qris',
        ];
        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . self::SERVER_KEY
        );

        $this->postJson('/midtrans/notification', $payload)
            ->assertOk()
            ->assertJson(['status' => 'ok']);

        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseHas('payments', [
            'order_id' => 'POS-TEST-HOOK',
            'status' => Payment::STATUS_PAID,
        ]);
        $this->assertEquals(9, $product->fresh()->stock);
    }

    public function test_webhook_with_invalid_signature_is_rejected(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(price: 20000, stock: 10);
        $this->makePayment($user, $product, 'POS-TEST-BADSIG', 22000);

        $payload = [
            'order_id' => 'POS-TEST-BADSIG',
            'status_code' => '200',
            'gross_amount' => '22000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'not-a-valid-signature',
        ];

        $this->postJson('/midtrans/notification', $payload)->assertStatus(403);

        $this->assertDatabaseCount('transactions', 0);
        $this->assertEquals(10, $product->fresh()->stock);
    }

    public function test_create_payment_fails_when_midtrans_is_not_configured(): void
    {
        config([
            'midtrans.client_key' => null,
            'midtrans.server_key' => null,
        ]);

        $user = User::factory()->create();
        $product = $this->makeProduct(price: 20000, stock: 10);

        $response = $this->actingAs($user)->postJson('/kasir/midtrans/create', [
            'items' => [['id' => $product->id, 'qty' => 1]],
            'method' => 'QRIS',
        ]);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_kasir_uses_midtrans_ui_when_configured(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/kasir');

        $response->assertOk();
        $response->assertSee('QRIS Dinamis (Midtrans)');
        $response->assertSee('Virtual Account / Transfer');
        $response->assertSee('app.sandbox.midtrans.com/snap/snap.js', false);
    }

    public function test_kasir_falls_back_to_manual_ui_when_not_configured(): void
    {
        config([
            'midtrans.client_key' => null,
            'midtrans.server_key' => null,
        ]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/kasir');

        $response->assertOk();
        $response->assertSee('Scan QRIS Toko');
        $response->assertSee('Nomor Rekening Toko');
        // Kedua blok dirender untuk perpindahan mode tanpa reload; status aktif
        // ditentukan oleh x-show dari variabel midtransEnabled.
        $response->assertViewHas('midtransEnabled', false);
        $response->assertDontSee('app.sandbox.midtrans.com/snap/snap.js', false);
    }

    private function makeProduct(float $price, int $stock): Product
    {
        $category = Category::create(['name' => 'Makanan']);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Nasi Goreng Spesial',
            'price' => $price,
            'stock' => $stock,
        ]);
    }

    private function makePayment(User $user, Product $product, string $orderId, float $amount): Payment
    {
        return Payment::create([
            'user_id' => $user->id,
            'order_id' => $orderId,
            'method' => 'QRIS',
            'amount' => $amount,
            'status' => Payment::STATUS_PENDING,
            'payload' => [
                'items' => [['id' => $product->id, 'qty' => 1]],
                'order_type' => 'Dine In',
                'customer_name' => 'Tamu Status',
                'table_number' => 'Meja 03',
                'notes' => null,
            ],
        ]);
    }
}

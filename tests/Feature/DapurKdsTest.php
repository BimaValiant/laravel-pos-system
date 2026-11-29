<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DapurKdsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-23 12:00:00', 'Asia/Jakarta'));
    }

    public function test_guest_cannot_access_dapur()
    {
        $response = $this->get('/dapur');
        $response->assertRedirect('/login');

        $dataResponse = $this->getJson('/dapur/data');
        $dataResponse->assertUnauthorized();
    }

    public function test_authenticated_user_can_access_dapur_page()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dapur');

        $response->assertStatus(200);
        $response->assertSee('Layar Dapur');
        $response->assertSee('Menunggu');
        $response->assertSee('Sedang Dimasak');
        $response->assertSee('Siap Saji Hari Ini');
    }

    public function test_dapur_data_endpoint_returns_json_orders()
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Makanan']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Steak Wagyu',
            'price' => 150000,
            'stock' => 10,
        ]);

        $trx = Transaction::create([
            'invoice_number' => 'INV-TEST-KDS-01',
            'user_id' => $user->id,
            'order_type' => 'Dine In',
            'customer_name' => 'Chef Gordon',
            'table_number' => 'Meja 05',
            'payment_method' => 'Cash',
            'status' => 'Completed',
            'status_dapur' => 'menunggu',
            'subtotal' => 150000,
            'discount' => 0,
            'tax' => 15000,
            'total_amount' => 165000,
            'paid_amount' => 200000,
            'change_amount' => 35000,
            'notes' => 'Tingkat kematangan Medium Rare',
        ]);

        $trx->details()->create([
            'product_id' => $product->id,
            'qty' => 2,
            'price' => 150000,
            'subtotal' => 300000,
        ]);

        $response = $this->actingAs($user)->getJson('/dapur/data');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'counts' => [
                'menunggu' => 1,
                'dimasak' => 0,
            ],
        ]);

        $data = $response->json();
        $this->assertCount(1, $data['orders']);
        $this->assertSame('INV-TEST-KDS-01', $data['orders'][0]['invoice_number']);
        $this->assertSame('Tingkat kematangan Medium Rare', $data['orders'][0]['notes']);
        $this->assertSame('Steak Wagyu', $data['orders'][0]['items'][0]['name']);
        $this->assertSame(2, $data['orders'][0]['items'][0]['qty']);
    }

    public function test_patch_status_dapur_updates_order_status()
    {
        $user = User::factory()->create();

        $trx = Transaction::create([
            'invoice_number' => 'INV-TEST-PATCH-01',
            'user_id' => $user->id,
            'order_type' => 'Dine In',
            'payment_method' => 'Cash',
            'status' => 'Completed',
            'status_dapur' => 'menunggu',
            'subtotal' => 50000,
            'discount' => 0,
            'tax' => 5000,
            'total_amount' => 55000,
            'paid_amount' => 60000,
            'change_amount' => 5000,
        ]);

        // 1. Menunggu -> Dimasak
        $response1 = $this->actingAs($user)->patchJson("/dapur/{$trx->id}/status", [
            'status' => 'dimasak',
        ]);
        $response1->assertStatus(200);
        $response1->assertJson([
            'success' => true,
            'status_dapur' => 'dimasak',
        ]);
        $this->assertDatabaseHas('transactions', [
            'id' => $trx->id,
            'status_dapur' => 'dimasak',
        ]);

        // 2. Dimasak -> Siap Saji
        $response2 = $this->actingAs($user)->patchJson("/dapur/{$trx->id}/status", [
            'status' => 'siap_saji',
        ]);
        $response2->assertStatus(200);
        $response2->assertJson([
            'success' => true,
            'status_dapur' => 'siap_saji',
        ]);
        $this->assertDatabaseHas('transactions', [
            'id' => $trx->id,
            'status_dapur' => 'siap_saji',
        ]);
    }

    public function test_pos_store_automatically_sets_status_dapur_to_menunggu()
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Minuman']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Ice Lemon Tea',
            'price' => 12000,
            'stock' => 20,
        ]);

        $response = $this->actingAs($user)->postJson('/kasir', [
            'items' => [
                ['id' => $product->id, 'qty' => 1],
            ],
            'paid_amount' => 20000,
            'order_type' => 'Dine In',
            'customer_name' => 'Tamu Meja 3',
            'table_number' => 'Meja 03',
            'notes' => 'Kurang manis',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('transactions', [
            'customer_name' => 'Tamu Meja 3',
            'status_dapur' => 'menunggu',
        ]);
    }
}

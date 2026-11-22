<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_unused_product_can_be_deleted()
    {
        $user = User::factory()->create();
        $product = $this->makeProduct('Menu Tanpa Transaksi');

        $response = $this->actingAs($user)->delete('/produk-kategori/' . $product->id);

        $response->assertRedirect('/produk-kategori');
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_product_used_in_transaction_cannot_be_deleted()
    {
        $user = User::factory()->create();
        $product = $this->makeProduct('Menu Sudah Terjual');
        $this->makeTransactionDetail($user, $product);

        $response = $this->actingAs($user)->delete('/produk-kategori/' . $product->id);

        $response->assertRedirect('/produk-kategori');
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    private function makeProduct(string $name): Product
    {
        $category = Category::firstOrCreate(['name' => 'Makanan']);

        return Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'price' => 25000,
            'stock' => 10,
        ]);
    }

    private function makeTransactionDetail(User $user, Product $product): TransactionDetail
    {
        $transaction = Transaction::create([
            'invoice_number' => 'INV-' . uniqid(),
            'user_id' => $user->id,
            'order_type' => 'Dine In',
            'payment_method' => 'Cash',
            'status' => 'Completed',
            'subtotal' => 25000,
            'discount' => 0,
            'tax' => 0,
            'total_amount' => 25000,
            'paid_amount' => 25000,
            'change_amount' => 0,
        ]);

        return TransactionDetail::create([
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
            'qty' => 1,
            'price' => 25000,
            'subtotal' => 25000,
        ]);
    }
}

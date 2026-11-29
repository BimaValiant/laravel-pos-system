<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftCashTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(int $price = 20000, int $stock = 20): Product
    {
        $category = Category::create(['name' => 'Shift Test']);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Menu Shift',
            'price' => $price,
            'stock' => $stock,
        ]);
    }

    public function test_kasir_can_open_shift(): void
    {
        $kasir = User::factory()->kasir()->create();

        $response = $this->actingAs($kasir)->post('/shift/open', [
            'opening_cash' => 150000,
            'notes' => 'Modal pagi',
        ]);

        $response->assertRedirect('/shift');
        $this->assertDatabaseHas('shifts', [
            'user_id' => $kasir->id,
            'opening_cash' => '150000.00',
            'closed_at' => null,
        ]);
    }

    public function test_kasir_cannot_open_second_active_shift(): void
    {
        $kasir = User::factory()->kasir()->create();
        Shift::create([
            'user_id' => $kasir->id,
            'opening_cash' => 100000,
            'opened_at' => now(),
        ]);

        $response = $this->actingAs($kasir)->post('/shift/open', [
            'opening_cash' => 50000,
        ]);

        $response->assertSessionHasErrors('shift');
        $this->assertEquals(1, Shift::where('user_id', $kasir->id)->whereNull('closed_at')->count());
    }

    public function test_closing_shift_calculates_cash_difference(): void
    {
        $kasir = User::factory()->kasir()->create();
        $product = $this->makeProduct(10000, 10);

        $this->actingAs($kasir)->post('/shift/open', ['opening_cash' => 50000])->assertRedirect();
        $shift = Shift::where('user_id', $kasir->id)->first();

        $this->actingAs($kasir)->postJson('/kasir', [
            'items' => [['id' => $product->id, 'qty' => 2]],
            'paid_amount' => 30000,
            'metode_pembayaran' => 'Tunai',
        ])->assertOk();

        $response = $this->actingAs($kasir)->post("/shift/{$shift->id}/close", [
            'closing_cash_actual' => 70000,
            'notes' => 'Tutup sore',
        ]);

        $response->assertRedirect('/shift');
        $shift->refresh();

        $this->assertNotNull($shift->closed_at);
        $this->assertEquals('72000.00', $shift->expected_cash);
        $this->assertEquals('70000.00', $shift->closing_cash_actual);
        $this->assertEquals('-2000.00', $shift->cash_difference);
    }

    public function test_transaction_is_attached_to_open_shift(): void
    {
        $kasir = User::factory()->kasir()->create();
        $product = $this->makeProduct(10000, 10);

        $this->actingAs($kasir)->post('/shift/open', ['opening_cash' => 0])->assertRedirect();
        $shift = Shift::where('user_id', $kasir->id)->first();

        $this->actingAs($kasir)->postJson('/kasir', [
            'items' => [['id' => $product->id, 'qty' => 1]],
            'paid_amount' => 20000,
            'metode_pembayaran' => 'Tunai',
        ])->assertOk();

        $this->assertDatabaseHas('transactions', [
            'user_id' => $kasir->id,
            'shift_id' => $shift->id,
        ]);
    }

    public function test_kasir_cannot_close_other_users_shift(): void
    {
        $kasirA = User::factory()->kasir()->create();
        $kasirB = User::factory()->kasir()->create();

        $shift = Shift::create([
            'user_id' => $kasirA->id,
            'opening_cash' => 100000,
            'opened_at' => now(),
        ]);

        $this->actingAs($kasirB)->post("/shift/{$shift->id}/close", [
            'closing_cash_actual' => 100000,
        ])->assertForbidden();

        $this->assertNull($shift->fresh()->closed_at);
    }
}

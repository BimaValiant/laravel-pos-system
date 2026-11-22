<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardPeriodFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-10 12:00:00', 'Asia/Jakarta'));
    }

    public function test_default_period_only_counts_today_transactions()
    {
        $user = User::factory()->create();
        $this->makeTransaction($user, 50000, '2026-11-10 09:00:00');
        $this->makeTransaction($user, 30000, '2026-11-08 09:00:00');
        $this->makeTransaction($user, 20000, '2026-10-20 09:00:00');

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertViewHas('period', 'today');
        $response->assertSee('Pendapatan Hari Ini');
        $this->assertEquals(50000, $response->viewData('periodRevenue'));
        $this->assertEquals(1, $response->viewData('periodTransactions'));
    }

    public function test_last_seven_days_period_includes_only_the_last_seven_days()
    {
        $user = User::factory()->create();
        $this->makeTransaction($user, 50000, '2026-11-10 09:00:00');
        $this->makeTransaction($user, 30000, '2026-11-08 09:00:00');
        $this->makeTransaction($user, 20000, '2026-10-20 09:00:00');

        $response = $this->actingAs($user)->get('/dashboard?period=7days');

        $response->assertOk();
        $response->assertViewHas('period', '7days');
        $response->assertSee('Pendapatan 7 Hari Terakhir');
        $this->assertEquals(80000, $response->viewData('periodRevenue'));
        $this->assertEquals(2, $response->viewData('periodTransactions'));
    }

    public function test_month_period_includes_all_transactions_this_month()
    {
        $user = User::factory()->create();
        $this->makeTransaction($user, 50000, '2026-11-10 09:00:00');
        $this->makeTransaction($user, 30000, '2026-11-08 09:00:00');
        $this->makeTransaction($user, 20000, '2026-11-01 08:00:00');
        $this->makeTransaction($user, 10000, '2026-10-31 23:00:00');

        $response = $this->actingAs($user)->get('/dashboard?period=month');

        $response->assertOk();
        $response->assertViewHas('period', 'month');
        $response->assertSee('Pendapatan Bulan Ini');
        $this->assertEquals(100000, $response->viewData('periodRevenue'));
        $this->assertEquals(3, $response->viewData('periodTransactions'));
    }

    public function test_recent_transactions_follow_the_selected_period()
    {
        $user = User::factory()->create();
        $this->makeTransaction($user, 50000, '2026-11-10 09:00:00', 'INV-TODAY');
        $this->makeTransaction($user, 40000, '2026-11-02 09:00:00', 'INV-EARLY-MONTH');
        $this->makeTransaction($user, 30000, '2026-10-20 09:00:00', 'INV-LAST-MONTH');

        $today = $this->actingAs($user)->get('/dashboard?period=today');
        $today->assertSee('INV-TODAY');
        $today->assertDontSee('INV-EARLY-MONTH');
        $today->assertDontSee('INV-LAST-MONTH');

        $sevenDays = $this->actingAs($user)->get('/dashboard?period=7days');
        $sevenDays->assertSee('INV-TODAY');
        $sevenDays->assertDontSee('INV-EARLY-MONTH');
        $sevenDays->assertDontSee('INV-LAST-MONTH');

        $month = $this->actingAs($user)->get('/dashboard?period=month');
        $month->assertSee('INV-TODAY');
        $month->assertSee('INV-EARLY-MONTH');
        $month->assertDontSee('INV-LAST-MONTH');
    }

    public function test_invalid_period_falls_back_to_today()
    {
        $user = User::factory()->create();
        $this->makeTransaction($user, 50000, '2026-11-10 09:00:00');

        $response = $this->actingAs($user)->get('/dashboard?period=unknown');

        $response->assertOk();
        $response->assertViewHas('period', 'today');
        $response->assertSee('Pendapatan Hari Ini');
        $this->assertEquals(50000, $response->viewData('periodRevenue'));
    }

    public function test_transaction_time_is_displayed_in_local_restaurant_time()
    {
        $user = User::factory()->create();
        $this->makeTransaction($user, 50000, '2026-11-10 07:20:00', 'INV-TIME-CHECK');

        $transaction = Transaction::where('invoice_number', 'INV-TIME-CHECK')->firstOrFail();

        // Tersimpan UTC, tetapi ditampilkan sebagai WIB.
        $this->assertSame('2026-11-10 00:20:00', $transaction->getRawOriginal('created_at'));
        $this->assertSame('07:20', $transaction->created_at_local->format('H:i'));

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('07:20 WIB');
    }

    private function makeTransaction(User $user, float $total, string $createdAt, ?string $invoice = null): Transaction
    {
        $transaction = Transaction::create([
            'invoice_number' => $invoice ?? 'INV-' . uniqid(),
            'user_id' => $user->id,
            'order_type' => 'Dine In',
            'payment_method' => 'Cash',
            'status' => 'Completed',
            'subtotal' => $total,
            'discount' => 0,
            'tax' => 0,
            'total_amount' => $total,
            'paid_amount' => $total,
            'change_amount' => 0,
        ]);

        $transaction->forceFill(['created_at' => Carbon::parse($createdAt, 'Asia/Jakarta')->utc()])->save();

        return $transaction;
    }
}

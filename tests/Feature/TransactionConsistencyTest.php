<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Memastikan angka transaksi di dashboard, riwayat transaksi, dan ticker POS
 * selalu berasal dari sumber data yang sama (hari lokal WIB).
 */
class TransactionConsistencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-12 10:00:00', 'Asia/Jakarta'));
    }

    public function test_dashboard_and_history_report_the_same_today_numbers(): void
    {
        $user = User::factory()->create();

        $this->makeTransaction($user, 14300, '2026-11-12 07:27:00');
        $this->makeTransaction($user, 48400, '2026-11-12 07:52:00');
        $this->makeTransaction($user, 29700, '2026-11-12 08:01:00');
        // Transaksi kemarin tidak boleh ikut terhitung sebagai "hari ini".
        $this->makeTransaction($user, 99900, '2026-11-11 09:00:00');

        $expectedTodayCount = 3;
        $expectedTodayRevenue = 14300 + 48400 + 29700;
        $expectedTotalRevenue = $expectedTodayRevenue + 99900;

        $dashboard = $this->actingAs($user)->get('/dashboard');
        $dashboard->assertOk();
        $this->assertSame($expectedTodayCount, $dashboard->viewData('periodTransactions'));
        $this->assertEquals($expectedTodayRevenue, $dashboard->viewData('periodRevenue'));
        $this->assertEquals($expectedTotalRevenue, $dashboard->viewData('totalRevenue'));

        $history = $this->actingAs($user)->get('/riwayat-transaksi');
        $history->assertOk();
        $this->assertSame($expectedTodayCount, $history->viewData('todayTransactions'));
        $this->assertEquals($expectedTodayRevenue, $history->viewData('todayRevenue'));
        $this->assertEquals($expectedTotalRevenue, $history->viewData('totalRevenue'));

        // Angka yang sama harus benar-benar terlihat di halaman.
        $dashboard->assertSee('Transaksi Hari Ini');
        $dashboard->assertSee((string) $expectedTodayCount);
        $history->assertSee('Rp' . number_format($expectedTodayRevenue, 0, ',', '.'));
        $history->assertSee('Hari ini Rp' . number_format($expectedTodayRevenue, 0, ',', '.'));
    }

    public function test_dashboard_recent_orders_subtitle_shows_the_true_period_total(): void
    {
        $user = User::factory()->create();

        // 7 transaksi hari ini, sementara daftar "Transaksi Terbaru" hanya memuat 6.
        for ($i = 1; $i <= 7; $i++) {
            $this->makeTransaction($user, 10000 * $i, sprintf('2026-11-12 0%d:00:00', $i));
        }

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('7 transaksi');
        $response->assertSee('menampilkan 6 terbaru');
    }

    public function test_pos_recent_orders_only_contains_today_and_shows_the_real_count(): void
    {
        $user = User::factory()->create();

        $this->makeTransaction($user, 15000, '2026-11-12 08:00:00', 'INV-TODAY-1');
        $this->makeTransaction($user, 25000, '2026-11-12 09:00:00', 'INV-TODAY-2');
        $this->makeTransaction($user, 35000, '2026-11-11 09:00:00', 'INV-YESTERDAY');

        $response = $this->actingAs($user)->get('/kasir');

        $response->assertOk();
        $this->assertSame(2, $response->viewData('todayOrdersCount'));

        $recentOrders = $response->viewData('recentOrders');
        $this->assertCount(2, $recentOrders);
        $this->assertTrue($recentOrders->every(
            fn (Transaction $trx) => $trx->invoice_number !== 'INV-YESTERDAY'
        ));

        $response->assertSee('2 order hari ini');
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

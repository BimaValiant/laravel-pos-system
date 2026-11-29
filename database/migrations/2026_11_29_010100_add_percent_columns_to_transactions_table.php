<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Simpan persentase diskon/pajak yang dipakai saat transaksi dibuat,
     * supaya struk lama tetap menampilkan angka yang benar saat aturan diubah.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('transactions', 'discount_percent')) {
                $table->decimal('discount_percent', 5, 2)->nullable()->after('discount');
            }

            if (! Schema::hasColumn('transactions', 'tax_percent')) {
                $table->decimal('tax_percent', 5, 2)->nullable()->after('tax');
            }
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['discount_percent', 'tax_percent']);
        });
    }
};

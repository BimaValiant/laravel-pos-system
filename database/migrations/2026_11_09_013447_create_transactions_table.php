<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('transactions', function (Blueprint $table) {
    $table->id();
    $table->string('invoice_number')->unique();
    $table->foreignId('user_id')->constrained();
    $table->decimal('subtotal', 12, 2);
    $table->decimal('discount', 12, 2)->default(0); // Diskon bertingkat
    $table->decimal('tax', 12, 2)->default(0);      // Pajak 10%
    $table->decimal('total_amount', 12, 2);
    $table->decimal('paid_amount', 12, 2);
    $table->decimal('change_amount', 12, 2);
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('transactions');
    }
};

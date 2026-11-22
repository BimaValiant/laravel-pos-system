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
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('order_type')->default('Dine In')->after('user_id');
            $table->string('customer_name')->nullable()->after('order_type');
            $table->string('table_number')->nullable()->after('customer_name');
            $table->string('payment_method')->default('Cash')->after('table_number');
            $table->string('status')->default('Completed')->after('payment_method');
            $table->text('notes')->nullable()->after('change_amount');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['order_type', 'customer_name', 'table_number', 'payment_method', 'status', 'notes']);
        });
    }
};


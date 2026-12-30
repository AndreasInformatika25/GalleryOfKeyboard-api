<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('status', 30)->default('menunggu_pembayaran');
            $table->string('payment_method', 30);
            $table->string('courier', 30);
            $table->decimal('shipping_cost', 15, 2)->default(0);
            $table->text('shipping_address');
            $table->timestamp('paid_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['status', 'payment_method', 'courier', 'shipping_cost', 'shipping_address', 'paid_at']);
        });
    }
};

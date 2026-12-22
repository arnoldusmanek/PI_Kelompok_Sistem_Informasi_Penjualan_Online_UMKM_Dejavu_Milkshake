<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('cashier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('transaction_type')->default('online'); // online | offline
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('cash_received', 10, 2)->nullable();
            $table->boolean('stock_restored')->default(false);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->string('promo_name')->nullable();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('method');           // cash | qris | bank_transfer
            $table->decimal('amount', 10, 2);
            $table->string('status')->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['discount_amount', 'promo_name']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('cashier_id');
            $table->dropColumn(['transaction_type', 'discount_amount', 'cash_received', 'stock_restored']);
        });
    }
};

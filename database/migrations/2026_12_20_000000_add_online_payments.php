<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_status', 16)->default('unpaid')->after('payment_method');
            // Online orders only: when an unpaid order lets its stock go.
            $table->timestamp('payment_expires_at')->nullable()->after('payment_status');
            $table->index(['payment_status', 'payment_expires_at']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('provider', 16)->default('paymongo');
            $table->string('checkout_session_id')->nullable()->unique();
            $table->text('checkout_url')->nullable();
            $table->string('provider_payment_id')->nullable()->unique();
            // gcash, paymaya, card: what the shopper actually paid with.
            $table->string('method', 32)->nullable();
            $table->unsignedInteger('amount_cents');
            $table->unsignedInteger('refunded_cents')->default(0);
            $table->string('status', 16)->default('unpaid');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['payment_status', 'payment_expires_at']);
            $table->dropColumn(['payment_status', 'payment_expires_at']);
        });
    }
};

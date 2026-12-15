<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Money sent back through PayMongo: a cancelled parcel, or a payment that came too late.
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            // The parcel refunded; null when the whole payment is (it came after the hold ended).
            $table->foreignId('sub_order_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->string('reason', 32); // parcel_cancelled, late_payment
            $table->string('provider_refund_id')->nullable()->unique();
            // pending (not sent yet), processing, succeeded, failed
            $table->string('status', 16)->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};

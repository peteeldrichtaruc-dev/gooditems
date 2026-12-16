<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Money a store pays Gooditems for the commission it owes on Cash on Delivery
 * parcels: a payout in reverse. Recorded by an admin, never edited; a mistake
 * is voided with a reason.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->string('method', 10); // gcash | bank
            $table->string('reference', 60);
            $table->date('received_on');
            $table->string('note', 500)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['store_id', 'voided_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlements');
    }
};

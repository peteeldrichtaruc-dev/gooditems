<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A stall asks to be paid its balance; an admin sends the money and
        // marks it paid with the reference, or declines it with a reason.
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->string('status', 16)->default('requested')->index();
            // A copy of where it goes, as it was when requested.
            $table->string('account_type', 16);
            $table->string('account_provider', 60);
            $table->string('account_name', 100);
            $table->text('account_number'); // encrypted
            $table->string('reference', 60)->nullable();
            $table->text('decline_reason')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payouts');
    }
};

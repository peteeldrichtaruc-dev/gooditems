<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sub_orders', function (Blueprint $table) {
            $table->string('courier', 60)->nullable()->after('total_cents');
            $table->string('tracking_number', 60)->nullable()->after('courier');
            $table->text('cancel_reason')->nullable()->after('tracking_number');
            $table->timestamp('processing_at')->nullable()->after('cancel_reason');
            $table->timestamp('shipped_at')->nullable()->after('processing_at');
            $table->timestamp('delivered_at')->nullable()->after('shipped_at');
            $table->timestamp('cancelled_at')->nullable()->after('delivered_at');
            $table->index(['store_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('sub_orders', function (Blueprint $table) {
            $table->dropIndex(['store_id', 'status']);
            $table->dropColumn(['courier', 'tracking_number', 'cancel_reason', 'processing_at', 'shipped_at', 'delivered_at', 'cancelled_at']);
        });
    }
};

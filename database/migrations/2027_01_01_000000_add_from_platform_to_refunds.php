<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Who sent a refund's money. Gooditems does for PayMongo refunds, and for Cash
 * on Delivery refunds staff decide and send themselves; the stall does for the
 * Cash on Delivery refunds it records. StoreEarnings takes the first kind off
 * the stall's balance and the second only off the commission it owes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->boolean('from_platform')->default(false)->after('method');
        });

        DB::table('refunds')->where('method', 'paymongo')->update(['from_platform' => true]);
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->dropColumn('from_platform');
        });
    }
};

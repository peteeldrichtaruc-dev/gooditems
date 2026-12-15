<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Platform settings an admin can change (key => value).
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Rates are basis points: 1000 = 10%, 750 = 7.5%.
        Schema::table('stores', function (Blueprint $table) {
            $table->unsignedSmallInteger('commission_bps')->nullable()->after('shipping_fee_cents');
        });

        // Recorded when the parcel is created, so later rate changes never touch it.
        Schema::table('sub_orders', function (Blueprint $table) {
            $table->unsignedSmallInteger('commission_bps')->default(0)->after('total_cents');
            $table->unsignedInteger('commission_cents')->default(0)->after('commission_bps');
            $table->integer('net_cents')->default(0)->after('commission_cents');
        });

        // Parcels from before commissions: the default 10% on their items.
        DB::table('sub_orders')->update([
            'commission_bps' => 1000,
            // Integer division, rounding halves up (as App\Support\Commission does).
            'commission_cents' => DB::raw(DB::getDriverName() === 'sqlite'
                ? '(items_cents * 1000 + 5000) / 10000'
                : 'FLOOR((items_cents * 1000 + 5000) / 10000)'),
        ]);
        DB::table('sub_orders')->update(['net_cents' => DB::raw('total_cents - commission_cents')]);
    }

    public function down(): void
    {
        Schema::table('sub_orders', function (Blueprint $table) {
            $table->dropColumn(['commission_bps', 'commission_cents', 'net_cents']);
        });
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn('commission_bps');
        });
        Schema::dropIfExists('settings');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Which version of the Terms (users) and Seller Agreement (stores) was agreed to, and when. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('terms_version', 20)->nullable()->after('role');
            $table->timestamp('terms_accepted_at')->nullable()->after('terms_version');
        });

        Schema::table('stores', function (Blueprint $table) {
            $table->string('seller_terms_version', 20)->nullable()->after('status');
            $table->timestamp('seller_terms_accepted_at')->nullable()->after('seller_terms_version');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['terms_version', 'terms_accepted_at']));
        Schema::table('stores', fn (Blueprint $table) => $table->dropColumn(['seller_terms_version', 'seller_terms_accepted_at']));
    }
};

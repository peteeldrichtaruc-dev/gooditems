<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            // One review per thing bought.
            $table->foreignId('order_item_id')->unique()->constrained()->cascadeOnDelete();
            // Kept when the author deletes their account ("A former shopper").
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('body')->nullable();
            // The stall's one reply (step 2).
            $table->text('reply')->nullable();
            $table->timestamp('replied_at')->nullable();
            // Hidden by staff (step 3): kept, but out of public pages and averages.
            $table->timestamp('hidden_at')->nullable();
            $table->foreignId('hidden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('hide_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['product_id', 'hidden_at', 'created_at']);
        });

        // Kept up to date from visible reviews, so boards need no extra queries.
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('rating_count')->default(0)->after('stock');
            $table->unsignedInteger('rating_sum')->default(0)->after('rating_count');
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['rating_count', 'rating_sum']));
        Schema::dropIfExists('reviews');
    }
};

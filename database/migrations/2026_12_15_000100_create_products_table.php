<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            // Drafts may not have a category yet; a category with products can't be deleted.
            $table->foreignId('category_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            // Integer centavos. Drafts may not have a price yet.
            $table->unsignedInteger('price_cents')->nullable();
            $table->unsignedInteger('compare_at_cents')->nullable();
            $table->unsignedInteger('stock')->default(0);
            $table->string('sku', 40)->nullable();
            $table->string('status', 20)->default('draft');
            // Set the first time it's published; the web address is fixed from then on.
            $table->timestamp('published_at')->nullable();
            // Set when staff unpublish it; cleared when the seller publishes again.
            $table->text('unpublished_reason')->nullable();
            $table->timestamp('unpublished_at')->nullable();
            $table->timestamps();

            $table->unique(['store_id', 'sku']);
            $table->index(['store_id', 'status']);
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('alt', 150)->nullable();
            // 0 is the main photo.
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('products');
    }
};

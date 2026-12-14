<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            // One level deep: a subcategory's parent is always a top-level category.
            $table->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->string('name', 60);
            $table->string('slug', 60)->unique();
            $table->string('blurb', 80)->nullable();
            $table->string('icon', 20)->nullable();
            $table->string('image_path')->nullable();
            // Order among siblings (top-level categories, or one parent's subcategories).
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['parent_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};

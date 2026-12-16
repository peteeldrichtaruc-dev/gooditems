<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Resized WebP copies of uploads (App\Support\Media): {width, height, widths}
 * of what MakeImageVariants made, null until it has run.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->json('variants')->nullable()->after('path');
        });

        Schema::table('stores', function (Blueprint $table) {
            $table->json('logo_variants')->nullable()->after('logo_path');
            $table->json('banner_variants')->nullable()->after('banner_path');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->json('image_variants')->nullable()->after('image_path');
        });
    }

    public function down(): void
    {
        Schema::table('product_images', fn (Blueprint $table) => $table->dropColumn('variants'));
        Schema::table('stores', fn (Blueprint $table) => $table->dropColumn(['logo_variants', 'banner_variants']));
        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn('image_variants'));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            // One store per user.
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            $table->string('name', 60);
            $table->string('slug', 60)->unique();
            $table->string('tagline', 100);
            $table->text('description');
            $table->string('logo_path')->nullable();
            $table->string('banner_path')->nullable();

            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 20)->nullable();

            // Pickup address (where couriers collect). Only town and province are public.
            $table->string('address_street');
            $table->string('address_barangay', 100);
            $table->string('address_city', 100);
            $table->string('address_province', 100);
            $table->string('address_region', 100);
            $table->string('address_postal_code', 4);

            // Flat shipping fee per order, set in the vendor dashboard (centavos).
            $table->unsignedInteger('shipping_fee_cents')->nullable();

            // Assigned on approval, counting up, never reused.
            $table->unsignedInteger('stall_number')->nullable()->unique();

            $table->string('status', 20)->default('pending')->index();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};

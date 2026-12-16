<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Problems with delivered parcels (chunk 11), and refunds that can come from
 * one: several per parcel, paid through PayMongo or sent by the stall.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('problem_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_order_id')->constrained()->cascadeOnDelete();
            // Kept when the shopper deletes their account, like their orders.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason', 24);
            $table->text('note');
            $table->string('wanted', 16); // refund, replacement
            $table->string('status', 20)->index();
            $table->string('resolution', 24)->nullable();
            $table->timestamp('reply_due_at');

            // Cash on Delivery: where the stall sends a refund (number encrypted).
            $table->string('refund_account_type', 8)->nullable(); // gcash, bank
            $table->string('refund_bank_name', 60)->nullable();
            $table->string('refund_account_name', 100)->nullable();
            $table->text('refund_account_number')->nullable();

            // The stall's reply (step 2).
            $table->string('stall_response', 20)->nullable();
            $table->text('stall_note')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('return_requested_at')->nullable();
            $table->timestamp('return_received_at')->nullable();
            $table->boolean('return_restocked')->default(false);
            $table->string('replacement_courier', 60)->nullable();
            $table->string('replacement_tracking', 60)->nullable();
            $table->timestamp('replacement_shipped_at')->nullable();

            // Gooditems (step 3).
            $table->timestamp('escalated_at')->nullable();
            $table->string('escalation_reason', 24)->nullable();
            $table->text('escalation_note')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('decision_note')->nullable();
            $table->timestamp('decided_at')->nullable();

            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['sub_order_id', 'status']);
        });

        Schema::create('problem_report_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('problem_report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->unique(['problem_report_id', 'order_item_id']);
        });

        Schema::create('problem_report_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('problem_report_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->json('variants')->nullable();
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::table('refunds', function (Blueprint $table) {
            // The foreign key needs an index once the unique one goes.
            $table->index('sub_order_id');
        });

        Schema::table('refunds', function (Blueprint $table) {
            $table->dropUnique(['sub_order_id']);
            // Cash on Delivery refunds have no payment: the stall sends the money.
            $table->foreignId('payment_id')->nullable()->change();
            $table->foreignId('problem_report_id')->nullable()->after('sub_order_id')->constrained()->nullOnDelete();
            $table->string('method', 16)->default('paymongo')->after('reason'); // paymongo, gcash, bank
            $table->string('reference', 80)->nullable()->after('method');
            $table->unsignedInteger('items_cents')->default(0)->after('amount_cents');
            $table->unsignedInteger('shipping_cents')->default(0)->after('items_cents');
            // Gooditems' commission on the refunded items, given back to the stall.
            $table->unsignedInteger('commission_returned_cents')->default(0)->after('shipping_cents');
            // Cash on Delivery: when the shopper said it arrived (or it was confirmed for them).
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('disputed_at')->nullable();
        });

        // Existing parcel refunds were the whole parcel.
        DB::table('refunds')->whereNotNull('sub_order_id')->orderBy('id')->each(function (object $refund) {
            $parcel = DB::table('sub_orders')->find($refund->sub_order_id);
            if ($parcel) {
                DB::table('refunds')->where('id', $refund->id)->update([
                    'items_cents' => $parcel->items_cents,
                    'shipping_cents' => $parcel->shipping_cents,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->dropConstrainedForeignId('problem_report_id');
            $table->dropColumn(['method', 'reference', 'items_cents', 'shipping_cents', 'commission_returned_cents', 'confirmed_at', 'disputed_at']);
        });
        Schema::table('refunds', function (Blueprint $table) {
            $table->unique('sub_order_id');
        });
        Schema::table('refunds', function (Blueprint $table) {
            $table->dropIndex(['sub_order_id']);
        });
        Schema::dropIfExists('problem_report_photos');
        Schema::dropIfExists('problem_report_items');
        Schema::dropIfExists('problem_reports');
    }
};

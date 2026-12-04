<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Coupon reservations/consumption.
     *
     * One row per (coupon, order) pair. A row is created atomically when a
     * payment starts (reservation), then transitions to 'used' on verified
     * settlement or 'released' when the order is cancelled/expired/failed or
     * the coupon is removed before payment starts.
     *
     * Quota (max_uses_total) counts rows with status in ('reserved','used').
     * Unique(coupon_id, order_id) prevents double-reserving the same coupon on
     * the same order; switching coupons creates a new row.
     */
    public function up(): void
    {
        Schema::create('coupon_redemptions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $t->string('status', 10)->default('reserved'); // reserved | used | released
            $t->dateTime('reserved_at')->nullable();
            $t->dateTime('used_at')->nullable();
            $t->dateTime('released_at')->nullable();
            $t->timestamps();
            $t->unique(['coupon_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_redemptions');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pricing breakdown snapshot on orders.
     *
     * `amount` stays the payable amount (what is sent to the gateway) for
     * backward compatibility. These columns carry the full decomposition so
     * historical invoices never change when products/coupons are edited later.
     */
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $t): void {
            $t->unsignedBigInteger('base_amount')->nullable()->after('amount');
            $t->unsignedTinyInteger('product_discount_percent')->nullable()->after('base_amount');
            $t->unsignedBigInteger('product_discount_amount')->nullable()->after('product_discount_percent');
            $t->string('purpose', 12)->default('purchase')->after('currency');
            $t->foreignId('coupon_id')->nullable()->after('product_discount_amount');
            $t->string('coupon_code', 40)->nullable()->after('coupon_id');
            $t->unsignedBigInteger('coupon_discount_amount')->nullable()->after('coupon_code');
            $t->json('price_snapshot')->nullable()->after('coupon_discount_amount');
            $t->text('product_description')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $t): void {
            $t->dropConstrainedForeignId('coupon_id');
            $t->dropColumn(['base_amount', 'product_discount_percent', 'product_discount_amount', 'purpose', 'coupon_id', 'coupon_code', 'coupon_discount_amount', 'price_snapshot']);
            $t->string('product_description', 500)->nullable()->change();
        });
    }
};

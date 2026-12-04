<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $t): void {
            $t->id();
            $t->string('code', 40)->unique();
            $t->string('type', 10)->default('percent'); // percent | fixed
            $t->unsignedTinyInteger('value_percent')->nullable();
            $t->unsignedBigInteger('value_idr')->nullable(); // rupiah (fixed)
            $t->unsignedBigInteger('value_usd')->nullable(); // cents (fixed)
            $t->string('applies_to', 10)->default('all');   // all | product
            $t->json('product_ids')->nullable();
            $t->string('available_for', 12)->default('both'); // purchase | renewal | both
            $t->dateTime('starts_at')->nullable();
            $t->dateTime('ends_at')->nullable();
            $t->unsignedInteger('max_uses_total')->nullable();
            $t->unsignedBigInteger('min_purchase_idr')->nullable();
            $t->unsignedBigInteger('min_purchase_usd')->nullable();
            $t->unsignedBigInteger('max_discount_idr')->nullable();
            $t->unsignedBigInteger('max_discount_usd')->nullable();
            $t->boolean('stackable_with_product_discount')->default(false);
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('usage_count')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};

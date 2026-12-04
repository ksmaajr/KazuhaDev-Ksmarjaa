<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Promo & presentation fields for products.
     *
     * - price_usd: optional independent USD price, stored as integer cents.
     *   Empty means not available in USD (not $0).
     * - discount_percent / discount_starts_at / discount_ends_at: product-level
     *   discount (nullable, optional schedule). 0/empty = disabled.
     * - description_format: content version so old plain-text is never parsed as
     *   Markdown. 'plain' = legacy, 'markdown' = sanitized limited markdown.
     * - accent_color: allow-listed color token/hex used to scope per-card CSS
     *   custom properties. Never raw CSS.
     */
    public function up(): void
    {
        Schema::table('license_products', function (Blueprint $t): void {
            $t->unsignedBigInteger('price_usd')->nullable()->after('price');
            $t->unsignedTinyInteger('discount_percent')->nullable()->after('price_usd');
            $t->dateTime('discount_starts_at')->nullable()->after('discount_percent');
            $t->dateTime('discount_ends_at')->nullable()->after('discount_starts_at');
            $t->string('description_format', 12)->default('plain')->after('description');
            $t->string('accent_color', 20)->nullable()->after('description_format');
            $t->text('description')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('license_products', function (Blueprint $t): void {
            $t->dropColumn(['price_usd', 'discount_percent', 'discount_starts_at', 'discount_ends_at', 'description_format', 'accent_color']);
            $t->string('description', 500)->nullable()->change();
        });
    }
};

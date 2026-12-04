<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('license_products', function (Blueprint $table): void {
            $table->boolean('is_lifetime')->default(false)->after('days');
            $table->unsignedTinyInteger('bonus_days')->nullable()->after('is_lifetime');
        });

        Schema::table('purchase_orders', function (Blueprint $table): void {
            $table->boolean('is_lifetime')->default(false)->after('duration_seconds');
            $table->unsignedTinyInteger('bonus_days')->nullable()->after('is_lifetime');
        });

        Schema::table('license_keys', function (Blueprint $table): void {
            $table->boolean('is_lifetime')->default(false)->after('duration_seconds');
        });
    }

    public function down(): void
    {
        Schema::table('license_keys', function (Blueprint $table): void {
            $table->dropColumn('is_lifetime');
        });

        Schema::table('purchase_orders', function (Blueprint $table): void {
            $table->dropColumn(['bonus_days', 'is_lifetime']);
        });

        Schema::table('license_products', function (Blueprint $table): void {
            $table->dropColumn(['bonus_days', 'is_lifetime']);
        });
    }
};

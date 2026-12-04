<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table): void {
            $table->string('gateway_currency', 3)->nullable()->after('gateway_fee');
            $table->decimal('gateway_amount', 18, 2)->nullable()->after('gateway_currency');
        });
        DB::table('payment_gateways')->where('provider', 'paypal')->update(['adapter_available' => true]);
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table): void {
            $table->dropColumn(['gateway_currency', 'gateway_amount']);
        });
        DB::table('payment_gateways')->where('provider', 'paypal')->update(['adapter_available' => false]);
    }
};

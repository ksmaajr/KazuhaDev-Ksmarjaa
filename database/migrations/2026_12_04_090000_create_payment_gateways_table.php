<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_gateways', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 40)->unique();
            $table->string('name', 100);
            $table->boolean('enabled')->default(false);
            $table->boolean('adapter_available')->default(false);
            $table->json('regions')->nullable();
            $table->json('currencies')->nullable();
            $table->json('payment_methods')->nullable();
            $table->unsignedInteger('priority')->default(100);
            $table->timestamps();
            $table->index(['enabled', 'priority']);
        });

        $legacyEnabled = Setting::valueFor('payment_enabled', '0') === '1';
        $now = now();
        DB::table('payment_gateways')->insert([
            ['provider' => 'sumopod', 'name' => 'SumoPod', 'enabled' => $legacyEnabled, 'adapter_available' => true, 'regions' => json_encode(['ID']), 'currencies' => json_encode(['IDR']), 'payment_methods' => json_encode(['QRIS']), 'priority' => 10, 'created_at' => $now, 'updated_at' => $now],
            ['provider' => 'paypal', 'name' => 'PayPal', 'enabled' => false, 'adapter_available' => false, 'regions' => json_encode(['GLOBAL']), 'currencies' => json_encode(['USD']), 'payment_methods' => json_encode(['PayPal']), 'priority' => 20, 'created_at' => $now, 'updated_at' => $now],
            ['provider' => 'stripe', 'name' => 'Stripe', 'enabled' => false, 'adapter_available' => false, 'regions' => json_encode(['GLOBAL']), 'currencies' => json_encode(['USD', 'EUR']), 'payment_methods' => json_encode(['Card']), 'priority' => 30, 'created_at' => $now, 'updated_at' => $now],
            ['provider' => 'xendit', 'name' => 'Xendit', 'enabled' => false, 'adapter_available' => false, 'regions' => json_encode(['ID', 'PH']), 'currencies' => json_encode(['IDR', 'PHP']), 'payment_methods' => json_encode(['QRIS', 'E-Wallet', 'Virtual Account']), 'priority' => 40, 'created_at' => $now, 'updated_at' => $now],
            ['provider' => 'midtrans', 'name' => 'Midtrans', 'enabled' => false, 'adapter_available' => false, 'regions' => json_encode(['ID']), 'currencies' => json_encode(['IDR']), 'payment_methods' => json_encode(['QRIS', 'Virtual Account', 'E-Wallet']), 'priority' => 50, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateways');
    }
};

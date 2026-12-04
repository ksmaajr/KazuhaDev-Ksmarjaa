<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('license_keys', function (Blueprint $table): void {
            $table->string('source', 16)->default('manual')->index();
            $table->string('source_package_name', 100)->nullable();
        });
        Schema::table('shortlink_packages', function (Blueprint $table): void {
            $table->json('game_ids')->nullable();
        });
        $defaultGameId = \Illuminate\Support\Facades\DB::table('games')->where('code', 'rules-of-survival')->value('id');
        if ($defaultGameId) {
            \Illuminate\Support\Facades\DB::table('shortlink_packages')->whereNull('game_ids')->update(['game_ids' => json_encode([(int) $defaultGameId])]);
        }
        \Illuminate\Support\Facades\DB::table('license_keys')->whereIn('id', \Illuminate\Support\Facades\DB::table('purchase_orders')->whereNotNull('issued_license_id')->select('issued_license_id'))->update(['source' => 'paid']);
        Schema::table('shortlink_download_tickets', function (Blueprint $table): void {
            $table->text('encrypted_ticket')->nullable()->change();
            $table->foreignId('license_key_id')->nullable()->constrained('license_keys')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('shortlink_download_tickets', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('license_key_id');
            $table->text('encrypted_ticket')->nullable(false)->change();
        });
        Schema::table('shortlink_packages', fn (Blueprint $table) => $table->dropColumn('game_ids'));
        Schema::table('license_keys', fn (Blueprint $table) => $table->dropColumn(['source', 'source_package_name']));
    }
};

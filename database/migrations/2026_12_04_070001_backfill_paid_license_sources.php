<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('license_keys')->whereIn('id', DB::table('purchase_orders')->whereNotNull('issued_license_id')->select('issued_license_id'))->update(['source' => 'paid']);
    }

    public function down(): void {}
};

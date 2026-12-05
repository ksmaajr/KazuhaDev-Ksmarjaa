<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('license_products', function (Blueprint $table): void {
            $table->unsignedInteger('sort_order')->default(0);
        });

        // Preserve the previous display order (newest first) as an ascending sort_order.
        $maxId = (int) DB::table('license_products')->max('id');

        DB::table('license_products')->select('id')->orderBy('id')->chunkById(500, function ($rows) use ($maxId): void {
            foreach ($rows as $row) {
                DB::table('license_products')->where('id', $row->id)->update([
                    'sort_order' => $maxId - (int) $row->id,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('license_products', function (Blueprint $table): void {
            $table->dropColumn('sort_order');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('discord_support_tickets', function (Blueprint $table): void {
            $table->string('staff_notification_id', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('discord_support_tickets', function (Blueprint $table): void {
            $table->dropColumn('staff_notification_id');
        });
    }
};

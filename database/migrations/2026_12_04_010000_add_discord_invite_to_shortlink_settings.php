<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shortlink_settings', function (Blueprint $table): void {
            $table->string('discord_invite_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shortlink_settings', function (Blueprint $table): void {
            $table->dropColumn('discord_invite_url');
        });
    }
};

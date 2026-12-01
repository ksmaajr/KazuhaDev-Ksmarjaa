<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discord_customer_role_states', function (Blueprint $table): void {
            $table->string('discord_user_id', 20)->primary();
            $table->boolean('managed')->default(false);
            $table->timestamp('checked_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discord_customer_role_states');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('discord_support_tickets', function (Blueprint $table) {
            $table->string('subject', 100)->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('related_order_id')->nullable();
            $table->string('workflow_state', 24)->default('open')->index();
            $table->timestamp('resolved_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('discord_support_tickets', function (Blueprint $table) {
            $table->dropIndex(['workflow_state']);
            $table->dropColumn(['subject', 'description', 'related_order_id', 'workflow_state', 'resolved_at']);
        });
    }
};

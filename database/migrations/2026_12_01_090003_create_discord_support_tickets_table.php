<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discord_support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->string('interaction_id', 20)->unique();
            $table->string('owner_id', 20)->index();
            $table->string('active_owner', 20)->nullable()->unique();
            $table->string('channel_id', 20)->nullable()->unique();
            $table->string('category', 24);
            $table->string('status', 20);
            $table->string('assignee_id', 20)->nullable();
            $table->string('priority', 8)->default('normal');
            $table->timestamps();
        });

        Schema::create('discord_support_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('discord_support_ticket_id')->constrained()->cascadeOnDelete();
            $table->string('interaction_id', 20)->unique();
            $table->string('actor_id', 20);
            $table->string('action', 24);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discord_support_actions');
        Schema::dropIfExists('discord_support_tickets');
    }
};

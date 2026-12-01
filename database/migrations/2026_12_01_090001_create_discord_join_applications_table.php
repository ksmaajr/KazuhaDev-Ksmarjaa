<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discord_join_applications', function (Blueprint $table): void {
            $table->id();
            $table->string('discord_user_id', 20)->unique();
            $table->string('interaction_id', 20)->unique();
            $table->string('language', 2);
            $table->text('motivation');
            $table->text('contribution');
            $table->string('status', 24)->index();
            $table->unsignedInteger('version')->default(1);
            $table->string('role_sync', 20)->nullable()->index();
            $table->string('review_note', 500)->nullable();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at');
            $table->timestamps();
        });

        Schema::create('discord_join_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('discord_join_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version');
            $table->string('action', 24);
            $table->string('interaction_id', 20)->nullable()->unique();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discord_join_reviews');
        Schema::dropIfExists('discord_join_applications');
    }
};

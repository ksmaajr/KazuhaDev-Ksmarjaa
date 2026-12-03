<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shortlink_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->text('provider_api_key')->nullable();
            $table->string('provider_link_url')->nullable();
            $table->string('provider_link_id')->nullable();
            $table->unsignedSmallInteger('ticket_checkpoints')->default(1);
            $table->unsignedSmallInteger('download_checkpoints')->default(0);
            $table->unsignedInteger('session_minutes')->default(1440);
            $table->unsignedInteger('ticket_minutes')->default(1440);
            $table->string('default_name')->default('Free User');
            $table->string('package_name')->default('Free 1 Day');
            $table->text('download_url')->nullable();
            $table->string('application_name')->nullable();
            $table->string('application_version')->nullable();
            $table->string('download_button')->default('Download');
            $table->timestamps();
        });

        Schema::create('shortlink_sessions', function (Blueprint $table): void {
            $table->id();
            $table->string('session_digest', 64)->unique();
            $table->json('configuration');
            $table->timestamp('expires_at')->index();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('shortlink_checkpoints', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shortlink_session_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('challenge_digest', 64)->unique();
            $table->string('provider_token_digest', 64)->nullable()->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->unique(['shortlink_session_id', 'position']);
        });

        Schema::create('shortlink_download_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shortlink_session_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('ticket_digest', 64)->unique();
            $table->text('encrypted_ticket');
            $table->string('key_hint', 24);
            $table->string('name');
            $table->string('package_name');
            $table->timestamp('expires_at')->index();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('shortlink_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shortlink_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 64);
            $table->timestamps();
            $table->index(['event', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shortlink_activities');
        Schema::dropIfExists('shortlink_download_tickets');
        Schema::dropIfExists('shortlink_checkpoints');
        Schema::dropIfExists('shortlink_sessions');
        Schema::dropIfExists('shortlink_settings');
    }
};

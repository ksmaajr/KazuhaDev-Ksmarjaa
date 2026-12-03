<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shortlink_packages', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->boolean('enabled')->default(true);
            $table->string('provider_link_url')->nullable();
            $table->string('provider_link_id')->nullable();
            $table->unsignedSmallInteger('ticket_checkpoints')->default(1);
            $table->unsignedSmallInteger('download_checkpoints')->default(0);
            $table->unsignedInteger('session_minutes')->default(1440);
            $table->unsignedInteger('ticket_minutes')->default(1440);
            $table->string('default_name')->default('Free User');
            $table->text('download_url')->nullable();
            $table->string('application_name')->nullable();
            $table->string('application_version')->nullable();
            $table->string('download_button')->default('Download');
            $table->string('discord_invite_url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['enabled', 'sort_order']);
        });

        $settings = DB::table('shortlink_settings')->where('id', 1)->first();
        if ($settings) {
            DB::table('shortlink_packages')->insert([
                'name' => $settings->package_name ?: 'Free 1 Day',
                'enabled' => (bool) $settings->enabled,
                'provider_link_url' => $settings->provider_link_url,
                'provider_link_id' => $settings->provider_link_id,
                'ticket_checkpoints' => $settings->ticket_checkpoints,
                'download_checkpoints' => $settings->download_checkpoints,
                'session_minutes' => $settings->session_minutes,
                'ticket_minutes' => $settings->ticket_minutes,
                'default_name' => $settings->default_name,
                'download_url' => $settings->download_url,
                'application_name' => $settings->application_name,
                'application_version' => $settings->application_version,
                'download_button' => $settings->download_button,
                'discord_invite_url' => $settings->discord_invite_url ?? null,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shortlink_packages');
    }
};

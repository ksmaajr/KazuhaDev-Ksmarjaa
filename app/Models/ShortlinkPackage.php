<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShortlinkPackage extends Model
{
    protected $fillable = [
        'name', 'enabled', 'provider_link_url', 'provider_link_id',
        'ticket_checkpoints', 'download_checkpoints', 'session_minutes',
        'ticket_minutes', 'default_name', 'download_url', 'application_name',
        'application_version', 'download_button', 'discord_invite_url', 'sort_order', 'game_ids',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'ticket_checkpoints' => 'integer',
            'download_checkpoints' => 'integer',
            'session_minutes' => 'integer',
            'ticket_minutes' => 'integer',
            'sort_order' => 'integer',
            'game_ids' => 'array',
        ];
    }
}

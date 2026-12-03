<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShortlinkSetting extends Model
{
    protected $fillable = ['enabled', 'provider_api_key', 'provider_link_url', 'provider_link_id', 'ticket_checkpoints', 'download_checkpoints', 'session_minutes', 'ticket_minutes', 'default_name', 'package_name', 'download_url', 'application_name', 'application_version', 'download_button', 'discord_invite_url'];

    protected $hidden = ['provider_api_key'];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'provider_api_key' => 'encrypted',
            'ticket_checkpoints' => 'integer',
            'download_checkpoints' => 'integer',
            'session_minutes' => 'integer',
            'ticket_minutes' => 'integer',
        ];
    }
}

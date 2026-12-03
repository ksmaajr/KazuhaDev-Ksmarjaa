<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShortlinkCheckpoint extends Model
{
    protected $fillable = ['shortlink_session_id', 'position', 'challenge_digest', 'provider_token_digest', 'expires_at', 'verified_at'];

    protected $hidden = ['challenge_digest', 'provider_token_digest'];

    protected function casts(): array
    {
        return ['position' => 'integer', 'expires_at' => 'immutable_datetime', 'verified_at' => 'immutable_datetime'];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShortlinkSession extends Model
{
    protected $fillable = ['session_digest', 'configuration', 'expires_at', 'revoked_at'];

    protected $hidden = ['session_digest', 'configuration'];

    protected function casts(): array
    {
        return ['configuration' => 'array', 'expires_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime'];
    }

    public function checkpoints(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ShortlinkCheckpoint::class);
    }

    public function ticket(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ShortlinkDownloadTicket::class);
    }
}

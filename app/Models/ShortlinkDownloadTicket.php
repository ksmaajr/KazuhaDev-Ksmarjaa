<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShortlinkDownloadTicket extends Model
{
    protected $fillable = ['shortlink_session_id', 'ticket_digest', 'encrypted_ticket', 'key_hint', 'name', 'package_name', 'license_key_id', 'expires_at', 'revoked_at'];

    protected $hidden = ['ticket_digest', 'encrypted_ticket'];

    public function licenseKey(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LicenseKey::class);
    }

    protected function casts(): array
    {
        return ['encrypted_ticket' => 'encrypted', 'expires_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime'];
    }
}

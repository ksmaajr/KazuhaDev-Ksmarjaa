<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShortlinkActivity extends Model
{
    protected $fillable = ['shortlink_session_id', 'event'];
}

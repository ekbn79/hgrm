<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChannelSession extends Model
{
    protected $fillable = ['channel', 'session_key', 'phone_hash', 'phone', 'state', 'data', 'expires_at'];

    protected function casts(): array
    {
        return ['phone' => 'encrypted', 'data' => 'array', 'expires_at' => 'datetime'];
    }
}

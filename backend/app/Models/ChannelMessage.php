<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChannelMessage extends Model
{
    protected $fillable = ['channel', 'direction', 'phone_hash', 'phone', 'body', 'grm_case_id', 'provider_message_id', 'status'];

    protected function casts(): array
    {
        return ['phone' => 'encrypted'];
    }
}

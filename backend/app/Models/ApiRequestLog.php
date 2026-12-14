<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiRequestLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['api_client_id', 'method', 'path', 'status', 'duration_ms', 'ip_address'];
}

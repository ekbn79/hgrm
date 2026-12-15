<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class IntegrationEvent extends Model
{
    protected $fillable = ['api_client_id', 'event', 'payload', 'status', 'attempts', 'last_error', 'available_at', 'delivered_at'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'available_at' => 'datetime', 'delivered_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $e) => $e->uuid ??= (string) Str::uuid());
    }

    public function apiClient(): BelongsTo
    {
        return $this->belongsTo(ApiClient::class);
    }
}

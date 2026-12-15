<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class District extends Model
{
    protected $fillable = ['region_id', 'code', 'name', 'notification_email', 'latitude', 'longitude'];

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function traditionalAuthorities(): HasMany
    {
        return $this->hasMany(TraditionalAuthority::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}

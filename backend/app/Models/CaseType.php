<?php

namespace App\Models;

use App\Enums\CaseKind;
use App\Enums\Priority;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CaseType extends Model
{
    protected $fillable = ['code', 'name', 'kind', 'parent_id', 'default_priority', 'sla_days', 'is_sensitive', 'is_active'];

    protected function casts(): array
    {
        return [
            'kind' => CaseKind::class,
            'default_priority' => Priority::class,
            'is_sensitive' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(CaseType::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(CaseType::class, 'parent_id');
    }
}

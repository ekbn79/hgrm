<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** A custom report definition (FRQ055) that can be shared and e-mailed on a schedule (FRQ065). */
class SavedReport extends Model
{
    public const SCHEDULES = ['none' => 'Not scheduled', 'daily' => 'Every day', 'weekly' => 'Every Monday', 'monthly' => 'First day of each month'];

    protected $fillable = ['user_id', 'name', 'group_by', 'filters', 'is_shared', 'schedule', 'recipients'];

    protected function casts(): array
    {
        return ['filters' => 'array', 'recipients' => 'array', 'is_shared' => 'boolean', 'last_sent_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeAvailableTo(Builder $q, User $user): Builder
    {
        return $q->where(fn (Builder $w) => $w->where('user_id', $user->id)->orWhere('is_shared', true));
    }

    public function isDue(\DateTimeInterface $now): bool
    {
        $now = Carbon::instance($now);
        if ($this->last_sent_at && $this->last_sent_at->isSameDay($now)) {
            return false;
        }

        return match ($this->schedule) {
            'daily' => true,
            'weekly' => $now->isMonday(),
            'monthly' => $now->day === 1,
            default => false,
        };
    }
}

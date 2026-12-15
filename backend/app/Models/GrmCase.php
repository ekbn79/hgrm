<?php

namespace App\Models;

use App\Enums\AssignedLevel;
use App\Enums\CaseChannel;
use App\Enums\CaseStatus;
use App\Enums\Priority;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A grievance / claim / suggestion / query case. Status changes go through App\Services\CaseWorkflow only.
 */
class GrmCase extends Model
{
    protected $table = 'grm_cases';

    protected $fillable = [
        'client_uuid', 'complainant_id', 'programme_id', 'case_type_id', 'channel', 'priority', 'subject', 'description',
        'district_id', 'traditional_authority_id', 'group_village_head', 'village', 'ward', 'catchment', 'beneficiary_ref',
        'latitude', 'longitude', 'external_system', 'external_ref',
    ];

    protected function casts(): array
    {
        return [
            'status' => CaseStatus::class,
            'channel' => CaseChannel::class,
            'priority' => Priority::class,
            'assigned_level' => AssignedLevel::class,
            'is_possible_duplicate' => 'boolean',
            'due_at' => 'datetime',
            'escalated_at' => 'datetime',
            'resolved_at' => 'datetime',
            'feedback_given_at' => 'datetime',
            'closed_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $c) {
            $c->uuid ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function complainant(): BelongsTo
    {
        return $this->belongsTo(Complainant::class);
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function caseType(): BelongsTo
    {
        return $this->belongsTo(CaseType::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function traditionalAuthority(): BelongsTo
    {
        return $this->belongsTo(TraditionalAuthority::class);
    }

    public function presenter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'presented_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(GrmCase::class, 'duplicate_of_id');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(CaseAction::class)->orderByDesc('action_date')->orderByDesc('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(CaseAttachment::class);
    }

    public function isSensitive(): bool
    {
        return (bool) $this->caseType?->is_sensitive;
    }

    public function isOverdue(): bool
    {
        return $this->due_at !== null && $this->due_at->isPast() && in_array($this->status->value, CaseStatus::open(), true);
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn($q->qualifyColumn('status'), CaseStatus::open());
    }

    public function scopeOverdue(Builder $q): Builder
    {
        return $q->open()->whereNotNull($q->qualifyColumn('due_at'))->where($q->qualifyColumn('due_at'), '<', now());
    }

    /**
     * Row-level data scope by role (FRQ011, NFFRQ016): district officers see their district,
     * programme officers see their programme, sensitive (GBV/SEA) cases need an extra permission.
     */
    /** With $aggregate, users holding reports.national count every district (used for totals only, never case lists). */
    public function scopeVisibleTo(Builder $q, User $user, bool $aggregate = false): Builder
    {
        if (! $user->hasPermission('cases.view_all') && ! ($aggregate && $user->hasPermission('reports.national'))) {
            $q->where(function (Builder $w) use ($user) {
                $matched = false;
                if ($user->hasPermission('cases.view_district') && $user->district_id) {
                    $w->orWhere('grm_cases.district_id', $user->district_id);
                    $matched = true;
                }
                if ($user->hasPermission('cases.view_programme') && $user->programme_id) {
                    $w->orWhere('grm_cases.programme_id', $user->programme_id);
                    $matched = true;
                }
                $w->orWhere('grm_cases.assigned_to', $user->id)->orWhere('grm_cases.presented_by', $user->id);
            });
        }
        if (! $user->hasPermission('cases.view_sensitive')) {
            $q->where(function (Builder $w) use ($user) {
                $w->whereDoesntHave('caseType', fn (Builder $t) => $t->where('is_sensitive', true))
                    ->orWhere('grm_cases.assigned_to', $user->id);
            });
        }

        return $q;
    }
}

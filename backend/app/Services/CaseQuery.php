<?php

namespace App\Services;

use App\Models\GrmCase;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Filters shared by the web list, API, dashboard and exports (FRQ049). Always scoped to what the user may see. */
class CaseQuery
{
    public const FILTERS = ['q', 'status', 'kind', 'case_type_id', 'programme_id', 'district_id', 'traditional_authority_id', 'channel', 'priority', 'assigned_level', 'from', 'to', 'overdue', 'duplicates', 'escalated', 'mine', 'updated_since'];

    public static function for(User $user, array $f, bool $aggregate = false): Builder
    {
        $q = GrmCase::query()->visibleTo($user, $aggregate);

        if (! empty($f['q'])) {
            $term = trim($f['q']);
            $q->where(fn (Builder $w) => $w->where('reference', 'like', "%{$term}%")
                ->orWhere('beneficiary_ref', $term)
                ->orWhere('subject', 'like', "%{$term}%")
                ->orWhere('village', 'like', "%{$term}%"));
        }
        foreach (['status', 'case_type_id', 'programme_id', 'district_id', 'traditional_authority_id', 'channel', 'priority', 'assigned_level'] as $col) {
            if (! empty($f[$col])) {
                is_array($f[$col]) ? $q->whereIn("grm_cases.{$col}", $f[$col]) : $q->where("grm_cases.{$col}", $f[$col]);
            }
        }
        if (! empty($f['kind'])) {
            $q->whereHas('caseType', fn (Builder $t) => $t->where('kind', $f['kind']));
        }
        if (! empty($f['from'])) {
            $q->whereDate('grm_cases.created_at', '>=', $f['from']);
        }
        if (! empty($f['to'])) {
            $q->whereDate('grm_cases.created_at', '<=', $f['to']);
        }
        if (! empty($f['updated_since'])) {
            $q->where('grm_cases.updated_at', '>', $f['updated_since']);
        }
        if (! empty($f['overdue'])) {
            $q->overdue();
        }
        if (! empty($f['duplicates'])) {
            $q->where('is_possible_duplicate', true);
        }
        if (! empty($f['escalated'])) {
            $q->whereNotNull('escalated_at');
        }
        if (! empty($f['mine'])) {
            $q->where(fn (Builder $w) => $w->where('assigned_to', $user->id)->orWhere('presented_by', $user->id));
        }

        return $q;
    }
}

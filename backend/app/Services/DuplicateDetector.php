<?php

namespace App\Services;

use App\Models\GrmCase;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;

/** Flags a case that the same PAP already raised (TOR c, FRQ019, FRQ060). */
class DuplicateDetector
{
    public function findOriginal(GrmCase $case): ?GrmCase
    {
        $phoneHash = $case->complainant?->phone_hash;
        if (! $phoneHash && ! $case->beneficiary_ref) {
            return null;
        }
        $days = (int) Setting::get('cases.duplicate_window_days', 60);

        return GrmCase::query()
            ->whereKeyNot($case->id)
            ->where('created_at', '>=', now()->subDays($days))
            ->whereNull('duplicate_of_id')
            ->where(function (Builder $q) use ($phoneHash, $case) {
                if ($phoneHash) {
                    $q->orWhereHas('complainant', fn (Builder $c) => $c->where('phone_hash', $phoneHash));
                }
                if ($case->beneficiary_ref) {
                    $q->orWhere('beneficiary_ref', $case->beneficiary_ref);
                }
            })
            ->when($case->programme_id, fn (Builder $q) => $q->where(fn ($w) => $w->where('programme_id', $case->programme_id)->orWhereNull('programme_id')))
            ->oldest()
            ->first();
    }
}

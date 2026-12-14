<?php

namespace App\Http\Controllers\Api;

use App\Enums\ActionType;
use App\Enums\CaseChannel;
use App\Enums\CaseStatus;
use App\Http\Controllers\Controller;
use App\Models\CaseType;
use App\Models\District;
use App\Models\Programme;
use Illuminate\Http\JsonResponse;

/** Reference data for forms; cached on the mobile device for offline use. */
class LookupController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'districts' => District::query()->with('traditionalAuthorities:id,district_id,name')->orderBy('name')->get(['id', 'code', 'name', 'region_id']),
            'programmes' => Programme::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'uses_catchment']),
            'case_types' => CaseType::query()->where('is_active', true)->orderBy('kind')->orderBy('name')->get(['id', 'code', 'name', 'kind', 'parent_id', 'is_sensitive', 'sla_days']),
            'statuses' => collect(CaseStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
            'channels' => collect(CaseChannel::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()]),
            'action_types' => collect(ActionType::manual())->map(fn ($a) => ['value' => $a->value, 'label' => $a->label()]),
            'version' => now()->toIso8601String(),
        ]);
    }
}

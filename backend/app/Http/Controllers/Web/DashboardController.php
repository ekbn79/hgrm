<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\Programme;
use App\Services\CaseQuery;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard): View
    {
        $filters = $request->only(['programme_id', 'district_id', 'from', 'to']);
        $user = $request->user();

        return view('dashboard', [
            'filters' => $filters,
            'data' => $dashboard->summary($user, $filters),
            'districts' => District::query()->orderBy('name')->get(['id', 'name']),
            'programmes' => Programme::query()->orderBy('name')->get(['id', 'code']),
            'attention' => CaseQuery::for($user, $filters)
                ->where(fn ($q) => $q->overdue()->orWhere(fn ($w) => $w->open()->whereIn('priority', ['critical', 'high'])))
                ->with(['caseType', 'district'])->orderBy('due_at')->limit(8)->get(),
            'recent' => CaseQuery::for($user, $filters)->with(['caseType', 'district'])->latest()->limit(6)->get(),
        ]);
    }
}

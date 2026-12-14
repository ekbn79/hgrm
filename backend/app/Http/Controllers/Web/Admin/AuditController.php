<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $logs = AuditLog::query()->with('user:id,name')
            ->when($request->input('event'), fn ($q, $e) => $q->where('event', 'like', "{$e}%"))
            ->when($request->input('user_id'), fn ($q, $u) => $q->where('user_id', $u))
            ->when($request->input('from'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->input('to'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.audit', ['logs' => $logs, 'users' => User::query()->orderBy('name')->get(['id', 'name'])]);
    }
}

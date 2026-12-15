<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChannelMessage;
use App\Models\IntegrationEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

/** Health dashboard for IT support (admin FR 7, NFFRQ021). */
class SystemController extends Controller
{
    public function index(): View
    {
        $dbOk = true;
        $dbMs = 0;
        try {
            $t = microtime(true);
            DB::select('select 1');
            $dbMs = round((microtime(true) - $t) * 1000, 1);
        } catch (Throwable) {
            $dbOk = false;
        }
        $disk = storage_path();

        return view('admin.system', [
            'checks' => [
                'Database' => [$dbOk, $dbOk ? "{$dbMs} ms" : 'unreachable'],
                'Queue backlog' => [($q = DB::table('jobs')->count()) < 500, "{$q} job(s) waiting"],
                'Failed jobs' => [($f = DB::table('failed_jobs')->count()) === 0, "{$f} failed"],
                'Integration events pending' => [($p = IntegrationEvent::query()->whereIn('status', ['pending', 'retrying'])->count()) < 100, "{$p} pending"],
                'Integration events failed' => [($ef = IntegrationEvent::query()->where('status', 'failed')->count()) === 0, "{$ef} failed"],
                'Outbound messages failed (24h)' => [($mf = ChannelMessage::query()->where('status', 'failed')->where('created_at', '>=', now()->subDay())->count()) === 0, "{$mf} failed"],
                'Disk free' => [($free = @disk_free_space($disk) ?: 0) > 5 * 1024 ** 3, round($free / 1024 ** 3, 1).' GB'],
                'Locked accounts' => [true, User::query()->where('locked_until', '>', now())->count().' locked'],
            ],
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'environment' => app()->environment(),
        ]);
    }
}

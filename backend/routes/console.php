<?php

use App\Enums\CaseStatus;
use App\Models\ChannelSession;
use App\Models\District;
use App\Models\GrmCase;
use App\Models\Programme;
use App\Models\SavedReport;
use App\Models\Setting;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CaseWorkflow;
use App\Services\Notifications\Notifier;
use App\Services\ReportBuilder;
use App\Services\ReportPdf;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

/*
| Scheduled jobs. Run `php artisan schedule:work` (Docker "scheduler" service) or a cron entry for schedule:run.
*/

// FRQ004 / FRQ015: remind assigned officers before cases fall due
Artisan::command('hgrm:remind-due', function (Notifier $notifier) {
    $days = (int) Setting::get('cases.reminder_days_before_due', 2);
    $cases = GrmCase::query()->open()->whereBetween('due_at', [now(), now()->addDays($days)])->with(['assignee', 'district'])->get();
    $cases->each(fn ($c) => $notifier->overdueReminder($c));
    $this->info("Reminded on {$cases->count()} case(s).");
})->purpose('Remind officers about cases close to their due date');

// FRQ007 / FRQ010: escalate overdue cases one level (once per level)
Artisan::command('hgrm:escalate-overdue', function (CaseWorkflow $workflow) {
    if (! Setting::get('cases.auto_escalate', true)) {
        return;
    }
    $count = 0;
    GrmCase::query()->overdue()->where('assigned_level', '!=', 'national')
        ->where(fn ($q) => $q->whereNull('escalated_at')->orWhere('escalated_at', '<', now()->subDays(7)))
        ->with(['district', 'programme'])->chunkById(100, function ($cases) use ($workflow, &$count) {
            foreach ($cases as $case) {
                $workflow->escalate($case, null, 'Not resolved within the service standard');
                $count++;
            }
        });
    $this->info("Escalated {$count} case(s).");
})->purpose('Escalate cases past their due date');

// NFFRQ009: disable accounts idle for 90 days
Artisan::command('hgrm:disable-idle-accounts', function () {
    $days = (int) Setting::get('auth.idle_account_days', 90);
    $users = User::query()->active()->where(fn ($q) => $q->where('last_login_at', '<', now()->subDays($days))
        ->orWhere(fn ($w) => $w->whereNull('last_login_at')->where('created_at', '<', now()->subDays($days))))->get();
    foreach ($users as $u) {
        $u->forceFill(['is_active' => false])->save();
        $u->tokens()->delete();
        AuditLogger::log('user.auto_disabled', $u, ['is_active' => true], ['is_active' => false]);
    }
    $this->info("Disabled {$users->count()} idle account(s).");
})->purpose('Disable accounts idle beyond the configured period');

// FRQ027: daily summary per district / programme focal inbox
Artisan::command('hgrm:daily-summary', function () {
    if (! Setting::get('notifications.daily_summary', true)) {
        return;
    }
    foreach ([District::class => 'district_id', Programme::class => 'programme_id'] as $model => $col) {
        $model::query()->whereNotNull('notification_email')->each(function ($unit) use ($col) {
            $q = fn () => GrmCase::query()->where($col, $unit->id);
            $body = "HGRM daily summary for {$unit->name} (".now()->toDateString().")\n\n".
                'New in last 24h: '.$q()->where('created_at', '>=', now()->subDay())->count()."\n".
                'Open: '.$q()->open()->count()."\n".
                'Awaiting investigation: '.$q()->where('status', CaseStatus::Referred->value)->count()."\n".
                'Overdue: '.$q()->overdue()->count()."\n".
                'Escalated: '.$q()->open()->whereNotNull('escalated_at')->count()."\n".
                'Resolved in last 24h: '.$q()->where('resolved_at', '>=', now()->subDay())->count()."\n";
            Mail::raw($body, fn ($m) => $m->to($unit->notification_email)->subject("[HGRM] Daily summary – {$unit->name}"));
        });
    }
})->purpose('Email daily case summaries to districts and programmes');

Artisan::command('hgrm:send-scheduled-reports', function (ReportBuilder $builder) {
    SavedReport::query()->where('schedule', '!=', 'none')->with('user')->each(function (SavedReport $report) use ($builder) {
        $owner = $report->user;
        if (! $owner || ! $owner->is_active || ! $owner->hasPermission('reports.view') || ! $report->isDue(now()) || empty($report->recipients)) {
            return;
        }
        $rows = $builder->run($owner, $report->filters ?? [], $report->group_by);
        $pdf = ReportPdf::render($report->name, $owner, $report->filters ?? [], $report->group_by, $rows);
        $file = Str::slug($report->name).'-'.now()->format('Ymd').'.pdf';
        Mail::raw("Attached is the scheduled HGRM report \"{$report->name}\" (".now()->toDateString().").\nIt contains aggregate figures only.\n\nSet up by {$owner->name} in HGRM MIS.",
            fn ($m) => $m->to($report->recipients)->subject("[HGRM] {$report->name}")->attachData($pdf, $file, ['mime' => 'application/pdf']));
        $report->forceFill(['last_sent_at' => now()])->save();
        AuditLogger::log('report.sent', $report, [], ['recipients' => $report->recipients]);
        $this->info("Sent {$report->name}");
    });
})->purpose('E-mail saved reports that are scheduled for today');

Artisan::command('hgrm:prune-channel-sessions', function () {
    ChannelSession::query()->where('expires_at', '<', now()->subDay())->delete();
})->purpose('Remove expired chatbot / USSD sessions');

Schedule::command('hgrm:deliver-integration-events')->everyMinute()->withoutOverlapping();
Schedule::command('hgrm:remind-due')->dailyAt('07:00');
Schedule::command('hgrm:escalate-overdue')->dailyAt('06:30');
Schedule::command('hgrm:daily-summary')->dailyAt('17:00');
Schedule::command('hgrm:send-scheduled-reports')->dailyAt('06:00');
Schedule::command('hgrm:disable-idle-accounts')->dailyAt('01:00');
Schedule::command('hgrm:prune-channel-sessions')->hourly();
Schedule::command('sanctum:prune-expired --hours=24')->daily();

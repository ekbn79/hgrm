<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CaseType;
use App\Models\District;
use App\Models\Programme;
use App\Models\SavedReport;
use App\Services\AuditLogger;
use App\Services\DashboardService;
use App\Services\ReportBuilder;
use App\Services\ReportPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Predefined and custom reports (FRQ054–FRQ058, FRQ063, FRQ065). Aggregates only: no personal data. */
class ReportController extends Controller
{
    public function __construct(private readonly ReportBuilder $builder) {}

    public function index(Request $request, DashboardService $dashboard): View
    {
        $filters = $this->filters($request);

        return view('reports.index', [
            'filters' => $filters,
            'summary' => $dashboard->summary($request->user(), $filters),
            'districtPerformance' => $this->builder->run($request->user(), $filters, 'district'),
        ] + $this->options());
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);

        return $this->csv($this->builder->run($request->user(), $filters, 'district'), 'district', 'hgrm-district-performance', $filters);
    }

    public function pdf(Request $request, DashboardService $dashboard): Response
    {
        $filters = $this->filters($request);
        $rows = $this->builder->run($request->user(), $filters, 'district');
        AuditLogger::log('report.exported', null, [], ['filters' => $filters, 'format' => 'pdf']);

        return $this->pdfResponse(ReportPdf::render('District performance report', $request->user(), $filters, 'district', $rows, $dashboard->summary($request->user(), $filters)['kpis']), 'hgrm-district-performance');
    }

    /** Custom report builder: pick filters and how to group the rows; run, export, save, share and schedule. */
    public function custom(Request $request): View|Response|StreamedResponse
    {
        $filters = $this->filters($request);
        $groupBy = (string) $request->input('group_by', 'district');
        $rows = $this->builder->run($request->user(), $filters, $groupBy);
        $title = $request->input('title') ?: 'Cases by '.Str::lower(ReportBuilder::GROUPS[$groupBy] ?? 'district');

        if ($request->input('format') === 'csv') {
            return $this->csv($rows, $groupBy, 'hgrm-'.Str::slug($title), $filters);
        }
        if ($request->input('format') === 'pdf') {
            AuditLogger::log('report.exported', null, [], ['filters' => $filters, 'group_by' => $groupBy, 'format' => 'pdf']);

            return $this->pdfResponse(ReportPdf::render($title, $request->user(), $filters, $groupBy, $rows), 'hgrm-'.Str::slug($title));
        }

        return view('reports.custom', [
            'filters' => $filters,
            'groupBy' => $groupBy,
            'title' => $title,
            'rows' => $rows,
            'totals' => ReportBuilder::totals($rows),
            'saved' => SavedReport::query()->availableTo($request->user())->with('user:id,name')->orderBy('name')->get(),
            'caseTypes' => CaseType::query()->orderBy('name')->get(['id', 'name']),
        ] + $this->options());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'group_by' => ['required', Rule::in(array_keys(ReportBuilder::GROUPS))],
            'is_shared' => ['nullable', 'boolean'],
            'schedule' => ['required', Rule::in(array_keys(SavedReport::SCHEDULES))],
            'recipients' => ['nullable', 'string', 'max:1000'],
        ]);
        $recipients = array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', (string) ($data['recipients'] ?? '')))));
        validator(['recipients' => $recipients], ['recipients' => ['array', 'max:20'], 'recipients.*' => ['email']])->validate();
        if ($data['schedule'] !== 'none' && ! $recipients) {
            return back()->withInput()->withErrors(['recipients' => 'Add at least one e-mail address for a scheduled report.']);
        }

        $report = SavedReport::query()->create([
            'user_id' => $request->user()->id,
            'name' => $data['name'],
            'group_by' => $data['group_by'],
            'filters' => $this->filters($request),
            'is_shared' => (bool) ($data['is_shared'] ?? false),
            'schedule' => $data['schedule'],
            'recipients' => $recipients,
        ]);
        AuditLogger::log('report.saved', $report, [], $report->only(['name', 'group_by', 'filters', 'schedule', 'recipients']));

        return redirect()->route('reports.saved.show', $report)->with('success', 'Report saved.');
    }

    public function show(Request $request, SavedReport $report): RedirectResponse
    {
        abort_unless($report->user_id === $request->user()->id || $report->is_shared, 404);

        return redirect()->route('reports.custom', $report->filters + ['group_by' => $report->group_by, 'title' => $report->name]);
    }

    public function destroy(Request $request, SavedReport $report): RedirectResponse
    {
        abort_unless($report->user_id === $request->user()->id || $request->user()->hasPermission('users.manage'), 403);
        AuditLogger::log('report.deleted', $report, $report->only(['name']), []);
        $report->delete();

        return redirect()->route('reports.custom')->with('success', 'Saved report deleted.');
    }

    private function filters(Request $request): array
    {
        return array_filter($request->only(ReportBuilder::FILTER_KEYS), fn ($v) => $v !== null && $v !== '');
    }

    private function options(): array
    {
        return [
            'districts' => District::query()->orderBy('name')->get(['id', 'name']),
            'programmes' => Programme::query()->orderBy('name')->get(['id', 'code', 'name']),
        ];
    }

    private function csv(Collection $rows, string $groupBy, string $name, array $filters): StreamedResponse
    {
        AuditLogger::log('report.exported', null, [], ['filters' => $filters, 'group_by' => $groupBy, 'format' => 'csv']);
        $totals = ReportBuilder::totals($rows);

        return response()->streamDownload(function () use ($rows, $groupBy, $totals) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [ReportBuilder::GROUPS[$groupBy] ?? 'Group', 'Received', 'Open', 'Resolved', 'Overdue', 'Escalated', 'Resolution rate %', 'Avg days to resolve']);
            foreach ([...$rows, $totals] as $r) {
                fputcsv($out, [$r->label, $r->received, $r->open, $r->resolved, $r->overdue, $r->escalated, $r->rate, $r->avg_days]);
            }
            fclose($out);
        }, $name.'-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function pdfResponse(string $pdf, string $name): Response
    {
        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$name.'-'.now()->format('Ymd').'.pdf"',
        ]);
    }
}

<?php

namespace App\Http\Controllers\Web;

use App\Enums\ActionType;
use App\Enums\AssignedLevel;
use App\Enums\CaseChannel;
use App\Enums\CaseKind;
use App\Enums\CaseStatus;
use App\Enums\Priority;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCaseRequest;
use App\Models\CaseAttachment;
use App\Models\CaseType;
use App\Models\District;
use App\Models\GrmCase;
use App\Models\Programme;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CaseQuery;
use App\Services\CaseWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CaseController extends Controller
{
    public function __construct(private readonly CaseWorkflow $workflow) {}

    public function index(Request $request): View
    {
        $filters = $request->only(CaseQuery::FILTERS);
        $cases = CaseQuery::for($request->user(), $filters)
            ->with(['caseType', 'programme', 'district', 'assignee'])
            ->latest('updated_at')->paginate(25)->withQueryString();

        return view('cases.index', $this->lookups() + ['cases' => $cases, 'filters' => $filters]);
    }

    public function create(): View
    {
        return view('cases.create', $this->lookups());
    }

    public function store(StoreCaseRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $channel = CaseChannel::tryFrom($data['channel'] ?? 'call_centre') ?? CaseChannel::CallCentre;
        $case = $this->workflow->register($data, $request->user(), $channel);
        $msg = "Case {$case->reference} registered.";
        if ($case->is_possible_duplicate) {
            $msg .= " Note: this person already raised case {$case->duplicateOf?->reference}.";
        }

        return redirect()->route('cases.show', $case)->with($case->is_possible_duplicate ? 'warning' : 'success', $msg);
    }

    public function show(Request $request, GrmCase $case): View
    {
        $this->authorizeView($request, $case);
        $case->load(['caseType', 'programme', 'district', 'traditionalAuthority', 'complainant', 'presenter', 'assignee', 'duplicateOf', 'actions.user', 'attachments']);
        AuditLogger::log('case.viewed', $case);

        $investigators = User::query()->active()
            ->whereHas('role.permissions', fn ($q) => $q->where('slug', 'cases.investigate'))
            ->where(fn ($q) => $q->where('district_id', $case->district_id)->orWhere('programme_id', $case->programme_id))
            ->orderBy('name')->get(['id', 'name', 'district_id', 'programme_id']);

        return view('cases.show', $this->lookups() + [
            'case' => $case,
            'investigators' => $investigators,
            'related' => $case->complainant?->phone_hash
                ? GrmCase::query()->visibleTo($request->user())->whereKeyNot($case->id)
                    ->whereHas('complainant', fn ($q) => $q->where('phone_hash', $case->complainant->phone_hash))->latest()->limit(5)->get()
                : collect(),
        ]);
    }

    public function addAction(Request $request, GrmCase $case): RedirectResponse
    {
        $this->authorizeView($request, $case);
        abort_unless($request->user()->hasPermission('cases.investigate') || $request->user()->hasPermission('cases.feedback') || $request->user()->hasPermission('cases.assign'), 403);
        $data = $request->validate([
            'type' => ['required', Rule::in(array_map(fn ($t) => $t->value, ActionType::manual()))],
            'description' => ['required', 'string', 'max:5000'],
            'action_date' => ['required', 'date', 'before_or_equal:today'],
        ]);
        $this->workflow->addAction($case, $request->user(), ActionType::from($data['type']), $data['description'], $data['action_date']);

        return back()->with('success', 'Action recorded.');
    }

    public function transition(Request $request, GrmCase $case, string $action): RedirectResponse
    {
        $this->authorizeView($request, $case);
        $user = $request->user();
        $need = ['classify' => 'cases.classify', 'refer' => 'cases.assign', 'investigate' => 'cases.investigate', 'resolve' => 'cases.resolve',
            'feedback' => 'cases.feedback', 'close' => 'cases.close', 'reopen' => 'cases.close', 'escalate' => 'cases.escalate'][$action];
        abort_unless($user->hasPermission($need), 403);

        try {
            match ($action) {
                'classify' => (function () use ($request, $case, $user) {
                    $d = $request->validate(['case_type_id' => ['required', 'exists:case_types,id'], 'programme_id' => ['nullable', 'exists:programmes,id'], 'priority' => ['nullable', Rule::enum(Priority::class)]]);
                    $this->workflow->classify($case, $user, (int) $d['case_type_id'], isset($d['programme_id']) ? (int) $d['programme_id'] : null, $d['priority'] ?? null);
                })(),
                'refer' => (function () use ($request, $case, $user) {
                    $d = $request->validate(['level' => ['required', 'in:district,programme,national'], 'assigned_to' => ['nullable', 'exists:users,id'], 'note' => ['nullable', 'string', 'max:1000'], 'district_id' => ['nullable', 'exists:districts,id']]);
                    if (! empty($d['district_id']) && ! $case->district_id) {
                        $case->district_id = (int) $d['district_id'];
                        $case->save();
                    }
                    $this->workflow->refer($case, $user, AssignedLevel::from($d['level']), $d['assigned_to'] ?? null, $d['note'] ?? null);
                })(),
                'investigate' => $this->workflow->startInvestigation($case, $user, $request->input('note')),
                'resolve' => $this->workflow->resolve($case, $user, $request->validate(['summary' => ['required', 'string', 'max:5000']])['summary'], $request->validate(['date' => ['nullable', 'date', 'before_or_equal:today']])['date'] ?? null),
                'feedback' => $this->workflow->giveFeedback($case, $user, $request->validate(['message' => ['required', 'string', 'max:480']])['message'], $request->boolean('notify_complainant')),
                'close' => $this->workflow->close($case, $user, $request->validate(['reason' => ['required', 'string', 'max:255']])['reason']),
                'reopen' => $this->workflow->reopen($case, $user, $request->validate(['reason' => ['required', 'string', 'max:255']])['reason']),
                'escalate' => $this->workflow->escalate($case, $user, $request->validate(['reason' => ['required', 'string', 'max:255']])['reason']),
            };
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('cases.show', $case)->with('success', 'Case updated.');
    }

    public function upload(Request $request, GrmCase $case): RedirectResponse
    {
        $this->authorizeView($request, $case);
        $request->validate(['file' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,pdf,mp3,m4a,aac,wav,mp4,docx,xlsx']]);
        $file = $request->file('file');
        CaseAttachment::query()->create([
            'grm_case_id' => $case->id, 'uploaded_by' => $request->user()->id, 'disk' => 'local',
            'path' => $file->store("cases/{$case->uuid}", 'local'),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime' => $file->getMimeType() ?? 'application/octet-stream', 'size' => $file->getSize(),
        ]);
        AuditLogger::log('case.attachment_added', $case);

        return back()->with('success', 'File attached.');
    }

    public function download(Request $request, GrmCase $case, CaseAttachment $attachment): StreamedResponse
    {
        $this->authorizeView($request, $case);
        abort_unless($attachment->grm_case_id === $case->id, 404);
        AuditLogger::log('case.attachment_downloaded', $case, [], ['attachment' => $attachment->id]);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    /** Case card download: every field is always present, so the spreadsheet has no gaps (TOR r). */
    public function card(Request $request, GrmCase $case): StreamedResponse
    {
        $this->authorizeView($request, $case);
        abort_unless($request->user()->hasPermission('cases.export') || $request->user()->hasPermission('cases.investigate'), 403);
        $case->load(['caseType', 'programme', 'district', 'traditionalAuthority', 'complainant', 'presenter', 'assignee', 'actions.user']);
        $showPii = $request->user()->hasPermission('complainants.view_pii');
        $v = fn ($x) => ($x === null || $x === '') ? '-' : (string) $x;
        $rows = [
            ['Case number', $case->reference], ['Status', $case->status->label()], ['Kind', $v($case->caseType?->kind?->label())],
            ['Case type', $v($case->caseType?->name)], ['Programme', $v($case->programme?->name)], ['Priority', $case->priority->label()],
            ['Channel', $case->channel->label()], ['Registered', $case->created_at->format('Y-m-d H:i')], ['Due', $v($case->due_at?->format('Y-m-d'))],
            ['District', $v($case->district?->name)], ['T/A', $v($case->traditionalAuthority?->name)], ['GVH', $v($case->group_village_head)],
            ['Village', $v($case->village)], ['Ward', $v($case->ward)], ['Catchment', $v($case->catchment)], ['ML / form number', $v($case->beneficiary_ref)],
            ['Complainant', $showPii ? $v($case->complainant?->displayName()) : 'Hidden'], ['Phone', $showPii ? $v($case->complainant?->phone) : 'Hidden'],
            ['Gender', $v($case->complainant?->gender)], ['Presented by', $v($case->presenter?->name)], ['Assigned to', $v($case->assignee?->name)],
            ['Level', $case->assigned_level->label()], ['Description', $case->description], ['Resolution', $v($case->resolution_summary)],
            ['Resolved', $v($case->resolved_at?->format('Y-m-d'))], ['Feedback given', $v($case->feedback_given_at?->format('Y-m-d'))],
            ['Closed', $v($case->closed_at?->format('Y-m-d'))], ['Satisfaction (1-5)', $v($case->satisfaction_rating)],
        ];
        AuditLogger::log('case.card_downloaded', $case);

        return response()->streamDownload(function () use ($rows, $case, $v) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Field', 'Value']);
            foreach ($rows as $r) {
                fputcsv($out, $r);
            }
            fputcsv($out, []);
            fputcsv($out, ['Action date', 'Type', 'By', 'Description']);
            foreach ($case->actions as $a) {
                fputcsv($out, [$a->action_date->toDateString(), $a->type->label(), $v($a->user?->name ?? 'System'), $a->description]);
            }
            fclose($out);
        }, "case-card-{$case->reference}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = CaseQuery::for($request->user(), $request->only(CaseQuery::FILTERS))->with(['caseType', 'programme', 'district', 'traditionalAuthority', 'assignee']);
        AuditLogger::log('cases.exported', null, [], ['filters' => $request->only(CaseQuery::FILTERS)]);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Case number', 'Registered', 'Status', 'Kind', 'Case type', 'Programme', 'District', 'T/A', 'Village', 'Catchment', 'ML/form number', 'Channel', 'Priority', 'Level', 'Assigned to', 'Due', 'Resolved', 'Closed', 'Days open', 'Duplicate', 'Satisfaction']);
            $query->orderBy('id')->chunk(500, function ($cases) use ($out) {
                foreach ($cases as $c) {
                    fputcsv($out, [
                        $c->reference, $c->created_at->format('Y-m-d'), $c->status->label(), $c->caseType?->kind?->label() ?? '-', $c->caseType?->name ?? '-',
                        $c->programme?->code ?? '-', $c->district?->name ?? '-', $c->traditionalAuthority?->name ?? '-', $c->village ?? '-', $c->catchment ?? '-',
                        $c->beneficiary_ref ?? '-', $c->channel->label(), $c->priority->label(), $c->assigned_level->label(), $c->assignee?->name ?? '-',
                        $c->due_at?->format('Y-m-d') ?? '-', $c->resolved_at?->format('Y-m-d') ?? '-', $c->closed_at?->format('Y-m-d') ?? '-',
                        (int) $c->created_at->diffInDays($c->resolved_at ?? now()), $c->is_possible_duplicate ? 'Yes' : 'No', $c->satisfaction_rating ?? '-',
                    ]);
                }
            });
            fclose($out);
        }, 'hgrm-cases-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function lookups(): array
    {
        return [
            'districts' => District::query()->with('traditionalAuthorities:id,district_id,name')->orderBy('name')->get(),
            'programmes' => Programme::query()->where('is_active', true)->orderBy('name')->get(),
            'caseTypes' => CaseType::query()->where('is_active', true)->orderBy('kind')->orderBy('name')->get(),
            'kinds' => CaseKind::cases(),
            'statuses' => CaseStatus::cases(),
            'channels' => CaseChannel::cases(),
            'priorities' => Priority::cases(),
            'actionTypes' => ActionType::manual(),
        ];
    }

    private function authorizeView(Request $request, GrmCase $case): void
    {
        abort_unless(GrmCase::query()->visibleTo($request->user())->whereKey($case->id)->exists(), 404);
    }
}

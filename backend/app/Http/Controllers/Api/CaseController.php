<?php

namespace App\Http\Controllers\Api;

use App\Enums\ActionType;
use App\Enums\AssignedLevel;
use App\Enums\CaseChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCaseRequest;
use App\Http\Resources\CaseResource;
use App\Models\CaseAttachment;
use App\Models\GrmCase;
use App\Services\CaseQuery;
use App\Services\CaseWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class CaseController extends Controller
{
    public function __construct(private readonly CaseWorkflow $workflow) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $cases = CaseQuery::for($request->user(), $request->only(CaseQuery::FILTERS))
            ->with(['caseType', 'programme', 'district'])
            ->latest('updated_at')
            ->paginate(min((int) $request->integer('per_page', 25), 100));

        return CaseResource::collection($cases);
    }

    public function store(StoreCaseRequest $request): JsonResponse
    {
        $data = $request->validated();
        $channel = CaseChannel::tryFrom($data['channel'] ?? 'mobile') ?? CaseChannel::Mobile;
        $case = $this->workflow->register($data, $request->user(), $channel);

        return (new CaseResource($case->load(['caseType', 'programme', 'district', 'complainant'])))->response()->setStatusCode(201);
    }

    public function show(Request $request, GrmCase $case): CaseResource
    {
        $this->authorizeView($request, $case);

        return new CaseResource($case->load(['caseType', 'programme', 'district', 'traditionalAuthority', 'complainant', 'presenter', 'assignee', 'duplicateOf', 'actions.user']));
    }

    public function addAction(Request $request, GrmCase $case): JsonResponse
    {
        $this->authorizeView($request, $case);
        $this->need($request, 'cases.investigate|cases.feedback|cases.assign');
        $data = $request->validate([
            'type' => ['required', Rule::in(array_map(fn ($t) => $t->value, ActionType::manual()))],
            'description' => ['required', 'string', 'max:5000'],
            'action_date' => ['nullable', 'date', 'before_or_equal:today'],
            'client_uuid' => ['nullable', 'uuid'],
        ]);
        $action = $this->workflow->addAction($case, $request->user(), ActionType::from($data['type']), $data['description'], $data['action_date'] ?? null, $data['client_uuid'] ?? null);

        return response()->json(['id' => $action->id], 201);
    }

    /** Single endpoint for all workflow transitions; each requires its own permission. */
    public function transition(Request $request, GrmCase $case, string $action): CaseResource
    {
        $this->authorizeView($request, $case);
        $user = $request->user();

        try {
            match ($action) {
                'classify' => $this->need($request, 'cases.classify') ?? $this->classify($request, $case),
                'refer' => $this->need($request, 'cases.assign') ?? $this->refer($request, $case),
                'investigate' => $this->need($request, 'cases.investigate') ?? $this->workflow->startInvestigation($case, $user, $request->string('note')->toString() ?: null),
                'resolve' => $this->need($request, 'cases.resolve') ?? $this->workflow->resolve($case, $user,
                    $request->validate(['summary' => ['required', 'string', 'max:5000']])['summary'], $request->input('date')),
                'feedback' => $this->need($request, 'cases.feedback') ?? $this->workflow->giveFeedback($case, $user,
                    $request->validate(['message' => ['required', 'string', 'max:480']])['message'], $request->boolean('notify_complainant', true)),
                'close' => $this->need($request, 'cases.close') ?? $this->workflow->close($case, $user,
                    $request->validate(['reason' => ['required', 'string', 'max:255']])['reason']),
                'reopen' => $this->need($request, 'cases.close') ?? $this->workflow->reopen($case, $user,
                    $request->validate(['reason' => ['required', 'string', 'max:255']])['reason']),
                'escalate' => $this->need($request, 'cases.escalate') ?? $this->workflow->escalate($case, $user,
                    $request->validate(['reason' => ['required', 'string', 'max:255']])['reason']),
                default => abort(404),
            };
        } catch (InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        return $this->show($request, $case->refresh());
    }

    public function upload(Request $request, GrmCase $case): JsonResponse
    {
        $this->authorizeView($request, $case);
        $request->validate(['file' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,pdf,mp3,m4a,aac,wav,mp4,docx,xlsx']]);
        $file = $request->file('file');
        $path = $file->store("cases/{$case->uuid}", 'local');
        $att = CaseAttachment::query()->create([
            'grm_case_id' => $case->id, 'uploaded_by' => $request->user()->id, 'disk' => 'local', 'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255), 'mime' => $file->getMimeType() ?? 'application/octet-stream', 'size' => $file->getSize(),
        ]);

        return response()->json(['id' => $att->id], 201);
    }

    private function classify(Request $request, GrmCase $case): GrmCase
    {
        $d = $request->validate(['case_type_id' => ['required', 'exists:case_types,id'], 'programme_id' => ['nullable', 'exists:programmes,id'], 'priority' => ['nullable', 'in:low,normal,high,critical']]);

        return $this->workflow->classify($case, $request->user(), (int) $d['case_type_id'], isset($d['programme_id']) ? (int) $d['programme_id'] : null, $d['priority'] ?? null);
    }

    private function refer(Request $request, GrmCase $case): GrmCase
    {
        $data = $request->validate([
            'level' => ['required', 'in:district,programme,national'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        return $this->workflow->refer($case, $request->user(), AssignedLevel::from($data['level']), $data['assigned_to'] ?? null, $data['note'] ?? null);
    }

    private function need(Request $request, string $permissions): null
    {
        foreach (explode('|', $permissions) as $p) {
            if ($request->user()->hasPermission($p)) {
                return null;
            }
        }
        abort(403, 'You do not have permission to perform this action.');
    }

    private function authorizeView(Request $request, GrmCase $case): void
    {
        abort_unless(GrmCase::query()->visibleTo($request->user())->whereKey($case->id)->exists(), 404);
    }
}

<?php

namespace App\Http\Controllers\Interop;

use App\Enums\ActionType;
use App\Enums\CaseChannel;
use App\Enums\CaseStatus;
use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Models\CaseType;
use App\Models\District;
use App\Models\GrmCase;
use App\Models\Programme;
use App\Services\CaseWorkflow;
use App\Services\InteropService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Interoperability API for programme MISs (SCTP Target MIS, UBR, Mthandizi/CSE-PWP). See docs/interoperability.md.
 * Partners use codes (programme, district, case type), not internal ids. A client bound to a programme
 * only sees that programme's cases.
 */
class InteropCaseController extends Controller
{
    public function __construct(private readonly CaseWorkflow $workflow) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate(['updated_since' => ['nullable', 'date'], 'status' => ['nullable', 'string'], 'per_page' => ['nullable', 'integer', 'max:500']]);
        $cases = $this->scoped($request)
            ->when($request->input('updated_since'), fn ($q, $d) => $q->where('updated_at', '>', $d))
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderBy('updated_at')->paginate((int) $request->input('per_page', 100));

        return response()->json([
            'data' => $cases->getCollection()->map(fn ($c) => InteropService::casePayload($c)),
            'meta' => ['current_page' => $cases->currentPage(), 'last_page' => $cases->lastPage(), 'total' => $cases->total()],
        ]);
    }

    public function show(Request $request, string $reference): JsonResponse
    {
        return response()->json(['data' => InteropService::casePayload($this->find($request, $reference))]);
    }

    /** A programme MIS forwards a grievance it received (e.g. from its own case management module). */
    public function store(Request $request): JsonResponse
    {
        $client = $this->client($request);
        $d = $request->validate([
            'external_ref' => ['required', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:5000'],
            'case_type' => ['nullable', 'string', 'exists:case_types,code'],
            'district' => ['nullable', 'string', 'exists:districts,code'],
            'village' => ['nullable', 'string', 'max:120'],
            'beneficiary_ref' => ['nullable', 'string', 'max:60'],
            'complainant.first_name' => ['nullable', 'string', 'max:100'],
            'complainant.last_name' => ['nullable', 'string', 'max:100'],
            'complainant.phone' => ['nullable', 'string', 'max:20'],
            'complainant.gender' => ['nullable', 'in:female,male,other'],
        ]);
        $existing = GrmCase::query()->where('external_system', $client->system)->where('external_ref', $d['external_ref'])->first();
        if ($existing) {
            return response()->json(['data' => InteropService::casePayload($existing)], 200); // idempotent
        }
        $case = $this->workflow->register([
            'description' => $d['description'],
            'case_type_id' => isset($d['case_type']) ? CaseType::query()->where('code', $d['case_type'])->value('id') : null,
            'district_id' => isset($d['district']) ? District::query()->where('code', $d['district'])->value('id') : null,
            'programme_id' => $client->programme_id ?? Programme::query()->where('code', $client->system)->value('id'),
            'village' => $d['village'] ?? null,
            'beneficiary_ref' => $d['beneficiary_ref'] ?? null,
            'external_system' => $client->system,
            'external_ref' => $d['external_ref'],
            'complainant' => $d['complainant'] ?? [],
        ], null, CaseChannel::Api);

        return response()->json(['data' => InteropService::casePayload($case)], 201);
    }

    /** Programme reports an action / feedback on a case it was asked to investigate (two-way flow, FRQ070). */
    public function addUpdate(Request $request, string $reference): JsonResponse
    {
        $case = $this->find($request, $reference);
        $d = $request->validate(['description' => ['required', 'string', 'max:5000'], 'action_date' => ['nullable', 'date', 'before_or_equal:today']]);
        $this->workflow->addAction($case, null, ActionType::Investigation, "[{$this->client($request)->system}] {$d['description']}", $d['action_date'] ?? null);
        if (in_array($case->status, [CaseStatus::Referred, CaseStatus::Classified], true)) {
            $this->workflow->startInvestigation($case, null, "Programme MIS ({$this->client($request)->system}) started investigation");
        }

        return response()->json(['data' => InteropService::casePayload($case->refresh())]);
    }

    /** Automatic closure of the case-management issue from the programme MIS (FRQ005). */
    public function resolve(Request $request, string $reference): JsonResponse
    {
        $case = $this->find($request, $reference);
        $d = $request->validate(['resolution_summary' => ['required', 'string', 'max:5000'], 'resolved_at' => ['nullable', 'date']]);
        try {
            $this->workflow->resolve($case, null, "[{$this->client($request)->system}] {$d['resolution_summary']}", $d['resolved_at'] ?? null);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json(['data' => InteropService::casePayload($case->refresh())]);
    }

    public function reference(): JsonResponse
    {
        return response()->json([
            'case_types' => CaseType::query()->where('is_active', true)->get(['code', 'name', 'kind']),
            'districts' => District::query()->orderBy('name')->get(['code', 'name']),
            'programmes' => Programme::query()->get(['code', 'name']),
            'statuses' => array_map(fn ($s) => $s->value, CaseStatus::cases()),
        ]);
    }

    private function client(Request $request): ApiClient
    {
        return $request->attributes->get('api_client');
    }

    private function scoped(Request $request): Builder
    {
        $client = $this->client($request);

        return GrmCase::query()->with(['caseType', 'programme', 'district', 'traditionalAuthority'])
            ->when($client->programme_id, fn ($q) => $q->where('programme_id', $client->programme_id))
            ->whereDoesntHave('caseType', fn ($t) => $t->where('is_sensitive', true)); // GBV/SEA never leave the HGRM
    }

    private function find(Request $request, string $reference): GrmCase
    {
        return $this->scoped($request)->where('reference', $reference)->firstOrFail();
    }
}

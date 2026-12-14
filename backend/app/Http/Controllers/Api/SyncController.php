<?php

namespace App\Http\Controllers\Api;

use App\Enums\ActionType;
use App\Enums\CaseChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCaseRequest;
use App\Http\Resources\CaseResource;
use App\Models\GrmCase;
use App\Services\CaseQuery;
use App\Services\CaseWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * Offline sync for the mobile app (FRQ028–FRQ036).
 * push: a batch of queued operations, each idempotent by client_uuid; per-operation results let the app
 *       keep failed items for manual conflict resolution.
 * pull: cases changed since the device's last sync, within the user's data scope.
 */
class SyncController extends Controller
{
    public function __construct(private readonly CaseWorkflow $workflow) {}

    public function push(Request $request): JsonResponse
    {
        $request->validate(['operations' => ['required', 'array', 'max:200'], 'operations.*.op' => ['required', 'in:create_case,add_action'], 'operations.*.client_uuid' => ['required', 'uuid']]);
        $user = $request->user();
        $results = [];

        foreach ($request->input('operations') as $op) {
            try {
                if ($op['op'] === 'create_case') {
                    abort_unless($user->hasPermission('cases.create'), 403, 'Not allowed to create cases');
                    $data = Validator::make(($op['data'] ?? []) + ['client_uuid' => $op['client_uuid']], StoreCaseRequest::caseRules())->validate();
                    $case = $this->workflow->register($data, $user, CaseChannel::Mobile);
                    $results[] = ['client_uuid' => $op['client_uuid'], 'status' => 'ok', 'reference' => $case->reference];
                } else {
                    $data = Validator::make($op['data'] ?? [], [
                        'reference' => ['required', 'string'],
                        'type' => ['required', 'in:'.implode(',', array_map(fn ($t) => $t->value, ActionType::manual()))],
                        'description' => ['required', 'string', 'max:5000'],
                        'action_date' => ['nullable', 'date', 'before_or_equal:today'],
                    ])->validate();
                    $case = GrmCase::query()->visibleTo($user)->where('reference', $data['reference'])->firstOrFail();
                    $this->workflow->addAction($case, $user, ActionType::from($data['type']), $data['description'], $data['action_date'] ?? null, $op['client_uuid']);
                    $results[] = ['client_uuid' => $op['client_uuid'], 'status' => 'ok', 'reference' => $case->reference];
                }
            } catch (ValidationException $e) {
                $results[] = ['client_uuid' => $op['client_uuid'], 'status' => 'rejected', 'errors' => $e->errors()];
            } catch (Throwable $e) {
                report($e);
                $results[] = ['client_uuid' => $op['client_uuid'], 'status' => 'error', 'message' => $e instanceof HttpException ? $e->getMessage() : 'Server error'];
            }
        }

        return response()->json(['results' => $results, 'server_time' => now()->toIso8601String()]);
    }

    public function pull(Request $request): JsonResponse
    {
        $request->validate(['since' => ['nullable', 'date']]);
        $cases = CaseQuery::for($request->user(), ['updated_since' => $request->input('since')])
            ->with(['caseType', 'programme', 'district', 'complainant', 'presenter', 'actions.user'])
            ->orderBy('updated_at')->limit(500)->get();

        return response()->json([
            'cases' => CaseResource::collection($cases)->resolve($request),
            'server_time' => now()->toIso8601String(),
            'has_more' => $cases->count() === 500,
        ]);
    }
}

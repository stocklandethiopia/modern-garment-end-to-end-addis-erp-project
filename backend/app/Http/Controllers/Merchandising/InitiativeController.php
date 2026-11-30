<?php

namespace App\Http\Controllers\Merchandising;

use App\Http\Controllers\Controller;
use App\Services\Integration\DocumentIntegrationService;
use App\Services\Merchandising\EvidenceSufficiencyService;
use App\Services\Merchandising\InitiativeConditionService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class InitiativeController extends Controller
{
    private const TYPES = [
        'NEW_BRAND',
        'NEW_COLLECTION',
        'CATEGORY_EXPANSION',
        'MARKET_ENTRY',
        'PRODUCT_INNOVATION',
        'CUSTOMER_OPPORTUNITY',
        'CAPABILITY_LED',
        'REPLENISHMENT',
        'SUSTAINABILITY_IMPROVEMENT',
        'QUALITY_IMPROVEMENT',
    ];

    public function index(TenantContext $tenantContext): JsonResponse
    {
        $tenantId = $tenantContext->tenantId();

        $items = DB::table('initiatives')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->paginate(25);

        $items->setCollection($items->getCollection()->map(function (object $initiative) use ($tenantId): object {
            $snapshot = DB::table('initiative_versions')
                ->where('tenant_id', $tenantId)
                ->where('initiative_id', $initiative->id)
                ->where('version_no', $initiative->current_version)
                ->value('snapshot');

            $initiative->current_snapshot = is_string($snapshot)
                ? json_decode($snapshot, true, 512, JSON_THROW_ON_ERROR)
                : $snapshot;

            return $initiative;
        }));

        return response()->json($items);
    }

    public function show(string $initiativeId, TenantContext $tenantContext, InitiativeConditionService $conditions): JsonResponse
    {
        $tenantId = $tenantContext->tenantId();
        $initiative = DB::table('initiatives')
            ->where('tenant_id', $tenantId)
            ->where('id', $initiativeId)
            ->first();

        abort_if($initiative === null, 404);

        $versions = DB::table('initiative_versions')
            ->where('tenant_id', $tenantId)
            ->where('initiative_id', $initiativeId)
            ->orderByDesc('version_no')
            ->get();

        $decisions = DB::table('initiative_decisions')
            ->where('tenant_id', $tenantId)
            ->where('initiative_id', $initiativeId)
            ->orderByDesc('initiative_version')
            ->orderByDesc('decided_at')
            ->get();

        $insights = DB::table('market_insights as i')
            ->join('insight_sources as s', function ($join): void {
                $join->on('s.id', '=', 'i.source_id')->on('s.tenant_id', '=', 'i.tenant_id');
            })
            ->where('i.tenant_id', $tenantId)
            ->where('i.initiative_id', $initiativeId)
            ->orderByDesc('i.observed_at')
            ->limit(100)
            ->get([
                'i.id',
                'i.insight_type',
                'i.title',
                'i.summary',
                'i.observed_at',
                'i.geography',
                'i.target_segment',
                'i.metric_name',
                'i.metric_value_numeric',
                'i.metric_value_text',
                'i.metric_unit',
                'i.confidence',
                's.source_name',
            ]);

        return response()->json([
            'data' => $initiative,
            'versions' => $versions,
            'decisions' => $decisions,
            'insights' => $insights,
            'conditions' => $conditions->forInitiative($tenantId, $initiativeId),
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext): JsonResponse
    {
        $tenantId = $tenantContext->tenantId();
        $data = $request->validate([
            'code' => [
                'required',
                'string',
                'max:80',
                'regex:/^[A-Z0-9][A-Z0-9_-]{1,79}$/',
                Rule::unique('initiatives', 'code')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'initiative_type' => ['required', Rule::in(self::TYPES)],
            'title' => ['required', 'string', 'max:200'],
            'problem_statement' => ['required', 'string', 'min:10', 'max:10000'],
            'objective' => ['required', 'string', 'min:5', 'max:10000'],
            'target_market' => ['required', 'string', 'max:160'],
            'target_consumer' => ['nullable', 'string', 'max:160'],
            'expected_benefit' => ['nullable', 'string', 'max:5000'],
            'sponsor_entity_id' => [
                'nullable',
                'uuid',
                Rule::exists('legal_entities', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
        ]);

        $initiativeId = (string) Str::uuid();
        $versionId = (string) Str::uuid();
        $actorId = (string) $request->user()->getAuthIdentifier();
        $now = now();

        DB::transaction(function () use ($data, $tenantId, $initiativeId, $versionId, $actorId, $now): void {
            DB::table('initiatives')->insert([
                'id' => $initiativeId,
                'tenant_id' => $tenantId,
                'sponsor_entity_id' => $data['sponsor_entity_id'] ?? null,
                'owner_user_id' => $actorId,
                'code' => $data['code'],
                'initiative_type' => $data['initiative_type'],
                'title' => $data['title'],
                'problem_statement' => $data['problem_statement'],
                'objective' => $data['objective'],
                'target_market' => $data['target_market'],
                'target_consumer' => $data['target_consumer'] ?? null,
                'expected_benefit' => $data['expected_benefit'] ?? null,
                'status' => 'DRAFT',
                'current_version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('initiative_versions')->insert([
                'id' => $versionId,
                'tenant_id' => $tenantId,
                'initiative_id' => $initiativeId,
                'version_no' => 1,
                'snapshot' => json_encode($data, JSON_THROW_ON_ERROR),
                'change_reason' => 'Initial initiative proposal',
                'created_by' => $actorId,
                'created_at' => $now,
            ]);

            $this->writeAudit($tenantId, $actorId, 'INITIATIVE_DRAFT_CREATED', 'INITIATIVE', $initiativeId, 'Initial initiative proposal');
        });

        return response()->json([
            'data' => DB::table('initiatives')->where('tenant_id', $tenantId)->where('id', $initiativeId)->first(),
            'version' => 1,
        ], 201);
    }

    public function submit(string $initiativeId, Request $request, TenantContext $tenantContext): JsonResponse
    {
        $tenantId = $tenantContext->tenantId();
        $actorId = (string) $request->user()->getAuthIdentifier();
        $canAdministerTenant = $tenantContext->canAdministerTenant();

        $initiative = DB::transaction(function () use ($initiativeId, $tenantId, $actorId, $canAdministerTenant): object {
            $initiative = DB::table('initiatives')
                ->where('tenant_id', $tenantId)
                ->where('id', $initiativeId)
                ->lockForUpdate()
                ->first();

            abort_if($initiative === null, 404);
            abort_unless(
                $initiative->owner_user_id === $actorId || $canAdministerTenant,
                403,
                'Only the initiative owner or a tenant administrator may submit it for screening.',
            );
            abort_unless($initiative->status === 'DRAFT', 422, 'Only a draft initiative can be submitted for screening.');

            DB::table('initiatives')->where('tenant_id', $tenantId)->where('id', $initiativeId)->update([
                'status' => 'SCREENING',
                'updated_at' => now(),
            ]);

            $this->writeAudit($tenantId, $actorId, 'INITIATIVE_SUBMITTED_FOR_SCREENING', 'INITIATIVE', $initiativeId, 'Sponsor submitted the initiative for screening');

            return DB::table('initiatives')->where('tenant_id', $tenantId)->where('id', $initiativeId)->first();
        });

        return response()->json(['data' => $initiative]);
    }

    public function advanceToAssessment(string $initiativeId, Request $request, TenantContext $tenantContext, EvidenceSufficiencyService $evidenceSufficiency): JsonResponse
    {
        $tenantId = $tenantContext->tenantId();
        $actorId = (string) $request->user()->getAuthIdentifier();

        $result = DB::transaction(function () use ($initiativeId, $tenantId, $actorId, $evidenceSufficiency): array {
            $initiative = DB::table('initiatives')
                ->where('tenant_id', $tenantId)
                ->where('id', $initiativeId)
                ->lockForUpdate()
                ->first();

            abort_if($initiative === null, 404);
            abort_unless($initiative->status === 'RESEARCH', 422, 'Only an initiative approved for research can enter assessment.');

            $coverage = $evidenceSufficiency->evaluate($tenantId, $initiative, 'ASSESSMENT');

            if ($coverage['status'] === 'NOT_CONFIGURED') {
                $hasEvidence = DB::table('market_insights')
                    ->where('tenant_id', $tenantId)
                    ->where('initiative_id', $initiativeId)
                    ->exists();

                abort_unless($hasEvidence, 422, 'At least one sourced market insight is required before assessment.');
            } else {
                abort_unless(
                    $coverage['status'] === 'MET',
                    422,
                    'Configured assessment evidence requirements are not satisfied.',
                );
            }

            DB::table('initiatives')->where('tenant_id', $tenantId)->where('id', $initiativeId)->update([
                'status' => 'ASSESSMENT',
                'updated_at' => now(),
            ]);

            $this->writeAudit($tenantId, $actorId, 'INITIATIVE_MOVED_TO_ASSESSMENT', 'INITIATIVE', $initiativeId, 'Research evidence attached; assessment started');

            return [
                'initiative' => DB::table('initiatives')->where('tenant_id', $tenantId)->where('id', $initiativeId)->first(),
                'evidence_coverage' => $coverage,
            ];
        });

        return response()->json([
            'data' => $result['initiative'],
            'evidence_coverage' => $result['evidence_coverage'],
        ]);
    }

    public function decide(
        string $initiativeId,
        Request $request,
        TenantContext $tenantContext,
        EvidenceSufficiencyService $evidenceSufficiency,
        InitiativeConditionService $conditionService,
        DocumentIntegrationService $documents,
    ): JsonResponse {
        abort_unless($tenantContext->canAdministerTenant(), 403, 'Tenant owner or admin approval is required.');

        $tenantId = $tenantContext->tenantId();
        $actorId = (string) $request->user()->getAuthIdentifier();
        $data = $request->validate([
            'decision' => ['required', Rule::in([
                'APPROVE_RESEARCH',
                'APPROVE',
                'APPROVE_CONDITIONAL',
                'RETURN_TO_RESEARCH',
                'PARK',
                'REJECT',
            ])],
            'reason' => ['required', 'string', 'min:10', 'max:5000'],
            'actions' => ['required_if:decision,APPROVE_CONDITIONAL', 'nullable', 'array', 'min:1', 'max:20'],
            'actions.*' => ['required', 'string', 'min:5', 'max:500'],
            'review_date' => ['required_if:decision,APPROVE_CONDITIONAL', 'nullable', 'date', 'after_or_equal:today'],
        ]);

        $actions = array_values(array_filter(
            array_map(static fn (string $action): string => trim($action), $data['actions'] ?? []),
            static fn (string $action): bool => $action !== '',
        ));
        abort_if(
            $data['decision'] === 'APPROVE_CONDITIONAL' && count($actions) === 0,
            422,
            'Conditional approval requires at least one actionable condition.',
        );
        $data['actions'] = $actions;
        $decisionId = (string) Str::uuid();

        $result = DB::transaction(function () use (
            $initiativeId,
            $tenantId,
            $actorId,
            $data,
            $evidenceSufficiency,
            $conditionService,
            $documents,
            $decisionId,
        ): array {
            $initiative = DB::table('initiatives')
                ->where('tenant_id', $tenantId)
                ->where('id', $initiativeId)
                ->lockForUpdate()
                ->first();

            abort_if($initiative === null, 404);
            abort_unless(
                $actorId !== $initiative->owner_user_id,
                403,
                'The initiative creator cannot approve their own screening or assessment decision.',
            );

            $stage = $initiative->status;
            $nextStatus = match ([$stage, $data['decision']]) {
                ['SCREENING', 'APPROVE_RESEARCH'] => 'RESEARCH',
                ['SCREENING', 'PARK'] => 'PARKED',
                ['SCREENING', 'REJECT'] => 'REJECTED',
                ['ASSESSMENT', 'APPROVE'] => 'APPROVED',
                ['ASSESSMENT', 'APPROVE_CONDITIONAL'] => 'CONDITIONALLY_APPROVED',
                ['ASSESSMENT', 'RETURN_TO_RESEARCH'] => 'RESEARCH',
                ['ASSESSMENT', 'PARK'] => 'PARKED',
                ['ASSESSMENT', 'REJECT'] => 'REJECTED',
                default => null,
            };

            abort_if($nextStatus === null, 422, 'This decision is not allowed at the current initiative stage.');

            $evidenceCoverage = null;
            if ($stage === 'SCREENING' && $data['decision'] === 'APPROVE_RESEARCH') {
                $evidenceCoverage = $evidenceSufficiency->evaluate($tenantId, $initiative, 'RESEARCH');

                abort_unless(
                    in_array($evidenceCoverage['status'], ['NOT_CONFIGURED', 'MET'], true),
                    422,
                    'Configured research evidence requirements are not satisfied.',
                );
            }

            DB::table('initiative_decisions')->insert([
                'id' => $decisionId,
                'tenant_id' => $tenantId,
                'initiative_id' => $initiativeId,
                'initiative_version' => $initiative->current_version,
                'stage' => $stage,
                'decision' => $data['decision'],
                'reason' => $data['reason'],
                'actions' => json_encode($data['actions'] ?? [], JSON_THROW_ON_ERROR),
                'review_date' => $data['review_date'] ?? null,
                'decided_by' => $actorId,
                'decided_at' => now(),
            ]);

            DB::table('initiatives')->where('tenant_id', $tenantId)->where('id', $initiativeId)->update([
                'status' => $nextStatus,
                'updated_at' => now(),
            ]);

            $this->writeAudit($tenantId, $actorId, 'INITIATIVE_DECISION_RECORDED', 'INITIATIVE', $initiativeId, $data['reason']);

            if ($data['decision'] === 'APPROVE_CONDITIONAL') {
                $conditionService->createFromConditionalDecision(
                    $tenantId,
                    $initiativeId,
                    $decisionId,
                    (int) $initiative->current_version,
                    $initiative->owner_user_id,
                    $actorId,
                    $data['review_date'],
                    $data['actions'],
                    $documents,
                );
            }

            return [
                'initiative' => DB::table('initiatives')
                    ->where('tenant_id', $tenantId)
                    ->where('id', $initiativeId)
                    ->first(),
                'evidence_coverage' => $evidenceCoverage,
            ];
        });

        $response = ['data' => $result['initiative']];
        if ($result['evidence_coverage'] !== null) {
            $response['evidence_coverage'] = $result['evidence_coverage'];
        }

        return response()->json($response);
    }

    public function revise(string $initiativeId, Request $request, TenantContext $tenantContext): JsonResponse
    {
        $tenantId = $tenantContext->tenantId();
        $actorId = (string) $request->user()->getAuthIdentifier();
        $data = $request->validate([
            'expected_version' => ['required', 'integer', 'min:1'],
            'change_reason' => ['required', 'string', 'min:10', 'max:500'],
            'sponsor_entity_id' => [
                'sometimes',
                'nullable',
                'uuid',
                Rule::exists('legal_entities', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'problem_statement' => ['sometimes', 'required', 'string', 'min:10', 'max:10000'],
            'objective' => ['sometimes', 'required', 'string', 'min:5', 'max:10000'],
            'target_market' => ['sometimes', 'required', 'string', 'max:160'],
            'target_consumer' => ['sometimes', 'nullable', 'string', 'max:160'],
            'expected_benefit' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]);

        $result = DB::transaction(function () use ($initiativeId, $tenantId, $actorId, $data, $tenantContext): array {
            $initiative = DB::table('initiatives')
                ->where('tenant_id', $tenantId)
                ->where('id', $initiativeId)
                ->lockForUpdate()
                ->first();

            abort_if($initiative === null, 404);
            abort_unless(
                $initiative->owner_user_id === $actorId || $tenantContext->canAdministerTenant(),
                403,
                'Only the initiative owner or a tenant administrator may revise a draft initiative.',
            );
            abort_unless($initiative->status === 'DRAFT', 422, 'Only a draft initiative can be revised. Reopen a parked or rejected initiative first.');
            abort_unless(
                (int) $initiative->current_version === (int) $data['expected_version'],
                409,
                'The initiative has changed since it was loaded. Refresh the record and apply the revision to the latest version.',
            );

            $content = [
                'code' => $initiative->code,
                'initiative_type' => $initiative->initiative_type,
                'sponsor_entity_id' => $initiative->sponsor_entity_id,
                'title' => $initiative->title,
                'problem_statement' => $initiative->problem_statement,
                'objective' => $initiative->objective,
                'target_market' => $initiative->target_market,
                'target_consumer' => $initiative->target_consumer,
                'expected_benefit' => $initiative->expected_benefit,
            ];

            foreach ([
                'title',
                'problem_statement',
                'objective',
                'target_market',
                'target_consumer',
                'expected_benefit',
            ] as $field) {
                if (array_key_exists($field, $data) && $data[$field] !== null) {
                    $data[$field] = trim($data[$field]);
                }
            }

            foreach ([
                'sponsor_entity_id',
                'title',
                'problem_statement',
                'objective',
                'target_market',
                'target_consumer',
                'expected_benefit',
            ] as $field) {
                if (array_key_exists($field, $data)) {
                    $content[$field] = $data[$field];
                }
            }

            $changed = false;
            foreach ([
                'sponsor_entity_id',
                'title',
                'problem_statement',
                'objective',
                'target_market',
                'target_consumer',
                'expected_benefit',
            ] as $field) {
                if (($content[$field] ?? null) !== ($initiative->{$field} ?? null)) {
                    $changed = true;
                    break;
                }
            }
            abort_unless($changed, 422, 'A revision must change at least one initiative field.');

            $version = (int) $initiative->current_version + 1;
            $now = now();

            DB::table('initiative_versions')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'initiative_id' => $initiativeId,
                'version_no' => $version,
                'snapshot' => json_encode($content, JSON_THROW_ON_ERROR),
                'change_reason' => trim($data['change_reason']),
                'created_by' => $actorId,
                'created_at' => $now,
            ]);

            DB::table('initiatives')->where('tenant_id', $tenantId)->where('id', $initiativeId)->update([
                'sponsor_entity_id' => $content['sponsor_entity_id'],
                'title' => $content['title'],
                'problem_statement' => $content['problem_statement'],
                'objective' => $content['objective'],
                'target_market' => $content['target_market'],
                'target_consumer' => $content['target_consumer'],
                'expected_benefit' => $content['expected_benefit'],
                'current_version' => $version,
                'updated_at' => $now,
            ]);

            $this->writeAudit(
                $tenantId,
                $actorId,
                'INITIATIVE_VERSION_REVISED',
                'INITIATIVE',
                $initiativeId,
                trim($data['change_reason']),
            );

            return [
                'initiative' => DB::table('initiatives')->where('tenant_id', $tenantId)->where('id', $initiativeId)->first(),
                'version' => $version,
            ];
        }, 3);

        return response()->json([
            'data' => $result['initiative'],
            'version' => $result['version'],
        ]);
    }

    public function reopen(string $initiativeId, Request $request, TenantContext $tenantContext): JsonResponse
    {
        $tenantId = $tenantContext->tenantId();
        $actorId = (string) $request->user()->getAuthIdentifier();
        $data = $request->validate([
            'expected_version' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $result = DB::transaction(function () use ($initiativeId, $tenantId, $actorId, $data, $tenantContext): array {
            $initiative = DB::table('initiatives')
                ->where('tenant_id', $tenantId)
                ->where('id', $initiativeId)
                ->lockForUpdate()
                ->first();

            abort_if($initiative === null, 404);
            abort_unless(
                $initiative->owner_user_id === $actorId || $tenantContext->canAdministerTenant(),
                403,
                'Only the initiative owner or a tenant administrator may request reopening.',
            );
            abort_unless(
                in_array($initiative->status, ['PARKED', 'REJECTED'], true),
                422,
                'Only a parked or rejected initiative can be reopened.',
            );
            abort_unless(
                (int) $initiative->current_version === (int) $data['expected_version'],
                409,
                'The initiative has changed since it was loaded. Refresh the record before reopening.',
            );

            // The parent initiative row is already locked above. All decision and
            // reopening commands lock that same parent before appending to this
            // immutable ledger, so it serializes competing decisions without
            // requiring UPDATE privilege on initiative_decisions.
            $lastDecision = DB::table('initiative_decisions')
                ->where('tenant_id', $tenantId)
                ->where('initiative_id', $initiativeId)
                ->orderByDesc('initiative_version')
                ->orderByDesc('decided_at')
                ->orderByDesc('id')
                ->first();

            abort_unless($lastDecision !== null, 422, 'A recorded park or rejection decision is required before reopening.');
            abort_unless(
                ($initiative->status === 'PARKED' && $lastDecision->decision === 'PARK')
                    || ($initiative->status === 'REJECTED' && $lastDecision->decision === 'REJECT'),
                422,
                'The latest recorded decision does not match the initiative state.',
            );
            abort_unless(
                (string) $lastDecision->decided_by !== $actorId,
                403,
                'The actor who parked or rejected the initiative cannot approve its reopening.',
            );

            $version = (int) $initiative->current_version + 1;
            $now = now();
            $snapshot = [
                'code' => $initiative->code,
                'initiative_type' => $initiative->initiative_type,
                'sponsor_entity_id' => $initiative->sponsor_entity_id,
                'title' => $initiative->title,
                'problem_statement' => $initiative->problem_statement,
                'objective' => $initiative->objective,
                'target_market' => $initiative->target_market,
                'target_consumer' => $initiative->target_consumer,
                'expected_benefit' => $initiative->expected_benefit,
            ];

            DB::table('initiative_versions')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'initiative_id' => $initiativeId,
                'version_no' => $version,
                'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR),
                'change_reason' => trim($data['reason']),
                'created_by' => $actorId,
                'created_at' => $now,
            ]);

            DB::table('initiative_decisions')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'initiative_id' => $initiativeId,
                'initiative_version' => $version,
                'stage' => $initiative->status,
                'decision' => 'REOPEN',
                'reason' => trim($data['reason']),
                'actions' => json_encode([], JSON_THROW_ON_ERROR),
                'review_date' => null,
                'decided_by' => $actorId,
                'decided_at' => $now,
            ]);

            DB::table('initiatives')->where('tenant_id', $tenantId)->where('id', $initiativeId)->update([
                'status' => 'DRAFT',
                'current_version' => $version,
                'updated_at' => $now,
            ]);

            $this->writeAudit($tenantId, $actorId, 'INITIATIVE_REOPENED', 'INITIATIVE', $initiativeId, trim($data['reason']));

            return [
                'initiative' => DB::table('initiatives')->where('tenant_id', $tenantId)->where('id', $initiativeId)->first(),
                'version' => $version,
            ];
        }, 3);

        return response()->json([
            'data' => $result['initiative'],
            'version' => $result['version'],
        ]);
    }

    private function writeAudit(
        string $tenantId,
        string $actorId,
        string $action,
        string $objectType,
        string $objectId,
        string $reason,
    ): void {
        DB::table('audit_events')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'actor_user_id' => $actorId,
            'action' => $action,
            'object_type' => $objectType,
            'object_id' => $objectId,
            'scope' => json_encode(['module' => 'INITIATIVE'], JSON_THROW_ON_ERROR),
            'reason' => $reason,
            'correlation_id' => (string) Str::uuid(),
            'occurred_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

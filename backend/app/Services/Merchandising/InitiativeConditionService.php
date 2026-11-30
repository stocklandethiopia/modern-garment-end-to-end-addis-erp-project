<?php

namespace App\Services\Merchandising;

use App\Services\Integration\DocumentIntegrationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InitiativeConditionService
{
    public function forInitiative(string $tenantId, string $initiativeId): array
    {
        return DB::table('initiative_conditions')
            ->where('tenant_id', $tenantId)
            ->where('initiative_id', $initiativeId)
            ->orderBy('condition_no')
            ->get()
            ->map(function (object $condition) use ($tenantId): object {
                $condition->events = DB::table('initiative_condition_events')
                    ->where('tenant_id', $tenantId)
                    ->where('condition_id', $condition->id)
                    ->orderBy('occurred_at')
                    ->get();

                return $condition;
            })
            ->all();
    }

    public function createFromConditionalDecision(
        string $tenantId,
        string $initiativeId,
        string $decisionId,
        int $initiativeVersion,
        string $ownerId,
        string $approverId,
        string $reviewDate,
        array $actions,
        DocumentIntegrationService $documents,
    ): array {
        $created = [];

        foreach (array_values($actions) as $index => $action) {
            $conditionId = (string) Str::uuid();
            $now = now();

            DB::table('initiative_conditions')->insert([
                'id' => $conditionId,
                'tenant_id' => $tenantId,
                'initiative_id' => $initiativeId,
                'conditional_decision_id' => $decisionId,
                'initiative_version' => $initiativeVersion,
                'condition_no' => $index + 1,
                'condition_text' => trim($action),
                'status' => 'OPEN',
                'owner_user_id' => $ownerId,
                'conditional_approver_id' => $approverId,
                'due_date' => $reviewDate,
                'submitted_by' => null,
                'submitted_at' => null,
                'evidence_reference' => null,
                'evidence_summary' => null,
                'submission_reason' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'review_reason' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $payload = [
                'condition_id' => $conditionId,
                'initiative_id' => $initiativeId,
                'conditional_decision_id' => $decisionId,
                'condition_no' => $index + 1,
                'status' => 'OPEN',
            ];

            $this->appendEvent(
                $tenantId,
                $conditionId,
                'condition:'.$conditionId.':created',
                'CREATED',
                $approverId,
                $payload,
                $documents,
            );
            $created[] = DB::table('initiative_conditions')->where('tenant_id', $tenantId)->where('id', $conditionId)->first();
        }

        return $created;
    }

    public function submitEvidence(
        string $tenantId,
        string $initiativeId,
        string $conditionId,
        string $actorId,
        array $data,
        DocumentIntegrationService $documents,
    ): object {
        return DB::transaction(function () use (
            $tenantId,
            $initiativeId,
            $conditionId,
            $actorId,
            $data,
            $documents,
        ): object {
            $initiative = DB::table('initiatives')
                ->where('tenant_id', $tenantId)
                ->where('id', $initiativeId)
                ->lockForUpdate()
                ->first();

            abort_if($initiative === null, 404);
            abort_unless($initiative->status === 'CONDITIONALLY_APPROVED', 422, 'Only a conditionally approved initiative can receive condition evidence.');
            abort_unless($initiative->owner_user_id === $actorId, 403, 'Only the initiative owner may submit condition evidence.');

            $condition = DB::table('initiative_conditions')
                ->where('tenant_id', $tenantId)
                ->where('initiative_id', $initiativeId)
                ->where('id', $conditionId)
                ->lockForUpdate()
                ->first();

            abort_if($condition === null, 404);

            $reference = trim($data['evidence_reference']);
            $summary = trim($data['evidence_summary']);
            $reason = trim($data['submission_reason']);

            if ($condition->status === 'SUBMITTED'
                && $condition->submitted_by === $actorId
                && $condition->evidence_reference === $reference
                && $condition->evidence_summary === $summary
                && $condition->submission_reason === $reason) {
                return $condition;
            }

            abort_unless(
                in_array($condition->status, ['OPEN', 'RETURNED'], true),
                422,
                'A condition can only receive evidence while it is open or returned for revision.',
            );

            $submissionNumber = DB::table('initiative_condition_events')
                ->where('tenant_id', $tenantId)
                ->where('condition_id', $conditionId)
                ->where('event_type', 'EVIDENCE_SUBMITTED')
                ->count() + 1;

            DB::table('initiative_conditions')
                ->where('tenant_id', $tenantId)
                ->where('id', $conditionId)
                ->update([
                    'status' => 'SUBMITTED',
                    'submitted_by' => $actorId,
                    'submitted_at' => now(),
                    'evidence_reference' => $reference,
                    'evidence_summary' => $summary,
                    'submission_reason' => $reason,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'review_reason' => null,
                    'updated_at' => now(),
                ]);

            $payload = [
                'condition_id' => $conditionId,
                'initiative_id' => $initiativeId,
                'submission_number' => $submissionNumber,
                'status' => 'SUBMITTED',
                'evidence_reference' => $reference,
            ];

            $this->appendEvent(
                $tenantId,
                $conditionId,
                'condition:'.$conditionId.':submitted:'.$submissionNumber,
                'EVIDENCE_SUBMITTED',
                $actorId,
                $payload,
                $documents,
            );

            $this->writeAudit(
                $tenantId,
                $actorId,
                'INITIATIVE_CONDITION_EVIDENCE_SUBMITTED',
                $conditionId,
                'Initiative condition evidence submitted for independent review.',
            );

            return DB::table('initiative_conditions')->where('tenant_id', $tenantId)->where('id', $conditionId)->first();
        }, 3);
    }

    public function decide(
        string $tenantId,
        string $initiativeId,
        string $conditionId,
        string $actorId,
        string $decision,
        string $reason,
        DocumentIntegrationService $documents,
    ): array {
        return DB::transaction(function () use (
            $tenantId,
            $initiativeId,
            $conditionId,
            $actorId,
            $decision,
            $reason,
            $documents,
        ): array {
            $initiative = DB::table('initiatives')
                ->where('tenant_id', $tenantId)
                ->where('id', $initiativeId)
                ->lockForUpdate()
                ->first();

            abort_if($initiative === null, 404);

            $condition = DB::table('initiative_conditions')
                ->where('tenant_id', $tenantId)
                ->where('initiative_id', $initiativeId)
                ->where('id', $conditionId)
                ->lockForUpdate()
                ->first();

            abort_if($condition === null, 404);

            $reason = trim($reason);

            if ($initiative->status === 'APPROVED'
                && $condition->status === 'VERIFIED'
                && $decision === 'VERIFY'
                && $condition->reviewed_by === $actorId
                && $condition->review_reason === $reason) {
                return ['condition' => $condition, 'initiative' => $initiative];
            }

            abort_unless($initiative->status === 'CONDITIONALLY_APPROVED', 422, 'The initiative is no longer awaiting conditional approval fulfillment.');

            if ($condition->status === 'VERIFIED' && $decision === 'VERIFY'
                && $condition->reviewed_by === $actorId
                && $condition->review_reason === $reason) {
                return ['condition' => $condition, 'initiative' => $initiative];
            }

            if ($condition->status === 'RETURNED' && $decision === 'RETURN'
                && $condition->reviewed_by === $actorId
                && $condition->review_reason === $reason) {
                return ['condition' => $condition, 'initiative' => $initiative];
            }

            abort_unless(
                $actorId !== $initiative->owner_user_id
                    && $actorId !== $condition->conditional_approver_id,
                403,
                'The initiative creator and conditional approver cannot verify or return their own condition.',
            );
            abort_unless($condition->status === 'SUBMITTED', 422, 'Only submitted condition evidence can be verified or returned.');

            $now = now();
            $nextStatus = $decision === 'VERIFY' ? 'VERIFIED' : 'RETURNED';

            DB::table('initiative_conditions')
                ->where('tenant_id', $tenantId)
                ->where('id', $conditionId)
                ->update([
                    'status' => $nextStatus,
                    'reviewed_by' => $actorId,
                    'reviewed_at' => $now,
                    'review_reason' => $reason,
                    'updated_at' => $now,
                ]);

            $submissionNumber = DB::table('initiative_condition_events')
                ->where('tenant_id', $tenantId)
                ->where('condition_id', $conditionId)
                ->where('event_type', 'EVIDENCE_SUBMITTED')
                ->count();

            $payload = [
                'condition_id' => $conditionId,
                'initiative_id' => $initiativeId,
                'status' => $nextStatus,
                'submission_number' => $submissionNumber,
                'review_reason' => $reason,
            ];

            $this->appendEvent(
                $tenantId,
                $conditionId,
                'condition:'.$conditionId.':'.$nextStatus.':'.$submissionNumber,
                $nextStatus,
                $actorId,
                $payload,
                $documents,
            );

            $this->writeAudit(
                $tenantId,
                $actorId,
                $decision === 'VERIFY' ? 'INITIATIVE_CONDITION_VERIFIED' : 'INITIATIVE_CONDITION_RETURNED',
                $conditionId,
                $reason,
            );

            $updatedCondition = DB::table('initiative_conditions')
                ->where('tenant_id', $tenantId)
                ->where('id', $conditionId)
                ->first();

            $updatedInitiative = DB::table('initiatives')
                ->where('tenant_id', $tenantId)
                ->where('id', $initiativeId)
                ->first();

            if ($decision === 'VERIFY') {
                $remaining = DB::table('initiative_conditions')
                    ->where('tenant_id', $tenantId)
                    ->where('initiative_id', $initiativeId)
                    ->where('status', '<>', 'VERIFIED')
                    ->count();

                if ($remaining === 0) {
                    $updatedInitiative = $this->completeInitiative(
                        $tenantId,
                        $initiative,
                        $actorId,
                        $documents,
                    );
                }
            }

            return ['condition' => $updatedCondition, 'initiative' => $updatedInitiative];
        }, 3);
    }

    private function completeInitiative(
        string $tenantId,
        object $initiative,
        string $actorId,
        DocumentIntegrationService $documents,
    ): object {
        $existing = DB::table('initiative_decisions')
            ->where('tenant_id', $tenantId)
            ->where('initiative_id', $initiative->id)
            ->where('decision', 'CONDITIONS_FULFILLED_APPROVED')
            ->first();

        if ($existing === null) {
            $conditions = DB::table('initiative_conditions')
                ->where('tenant_id', $tenantId)
                ->where('initiative_id', $initiative->id)
                ->orderBy('condition_no')
                ->get(['id', 'condition_no', 'condition_text', 'reviewed_by', 'reviewed_at']);

            DB::table('initiative_decisions')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'initiative_id' => $initiative->id,
                'initiative_version' => $initiative->current_version,
                'stage' => 'CONDITION_FULFILLMENT',
                'decision' => 'CONDITIONS_FULFILLED_APPROVED',
                'reason' => 'All required conditions attached to the conditional approval were independently verified.',
                'actions' => json_encode($conditions->map(fn (object $condition): array => [
                    'condition_id' => $condition->id,
                    'condition_no' => (int) $condition->condition_no,
                    'verified_by' => $condition->reviewed_by,
                    'verified_at' => $condition->reviewed_at,
                ])->all(), JSON_THROW_ON_ERROR),
                'review_date' => null,
                'decided_by' => $actorId,
                'decided_at' => now(),
            ]);
        }

        DB::table('initiatives')
            ->where('tenant_id', $tenantId)
            ->where('id', $initiative->id)
            ->where('status', 'CONDITIONALLY_APPROVED')
            ->update([
                'status' => 'APPROVED',
                'updated_at' => now(),
            ]);

        $payload = [
            'initiative_id' => $initiative->id,
            'initiative_version' => (int) $initiative->current_version,
            'final_decision' => 'CONDITIONS_FULFILLED_APPROVED',
            'condition_ids' => DB::table('initiative_conditions')
                ->where('tenant_id', $tenantId)
                ->where('initiative_id', $initiative->id)
                ->where('status', 'VERIFIED')
                ->orderBy('condition_no')
                ->pluck('id')
                ->all(),
        ];

        $encoded = json_encode($payload, JSON_THROW_ON_ERROR);
        $documents->enqueueDomainEvent($tenantId, [
            'event_key' => 'initiative-conditions-fulfilled:'.$initiative->id.':'.$initiative->current_version,
            'event_type' => 'INITIATIVE_CONDITIONS_FULFILLED',
            'aggregate_type' => 'INITIATIVE',
            'aggregate_id' => $initiative->id,
            'payload' => $payload,
            'payload_sha256' => hash('sha256', $encoded),
        ]);

        $this->writeAudit(
            $tenantId,
            $actorId,
            'INITIATIVE_CONDITIONS_FULFILLED',
            $initiative->id,
            'Every required conditional-approval action has independently verified evidence.',
        );

        return DB::table('initiatives')
            ->where('tenant_id', $tenantId)
            ->where('id', $initiative->id)
            ->first();
    }

    private function appendEvent(
        string $tenantId,
        string $conditionId,
        string $eventKey,
        string $eventType,
        string $actorId,
        array $payload,
        DocumentIntegrationService $documents,
    ): void {
        DB::table('initiative_condition_events')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'condition_id' => $conditionId,
            'event_key' => $eventKey,
            'event_type' => $eventType,
            'actor_user_id' => $actorId,
            'details' => json_encode($payload, JSON_THROW_ON_ERROR),
            'occurred_at' => now(),
        ]);

        $encoded = json_encode($payload, JSON_THROW_ON_ERROR);
        $documents->enqueueDomainEvent($tenantId, [
            'event_key' => $eventKey,
            'event_type' => 'INITIATIVE_CONDITION_'.$eventType,
            'aggregate_type' => 'INITIATIVE_CONDITION',
            'aggregate_id' => $conditionId,
            'payload' => $payload,
            'payload_sha256' => hash('sha256', $encoded),
        ]);
    }

    private function writeAudit(
        string $tenantId,
        string $actorId,
        string $action,
        string $objectId,
        string $reason,
    ): void {
        DB::table('audit_events')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'actor_user_id' => $actorId,
            'action' => $action,
            'object_type' => 'INITIATIVE_CONDITION',
            'object_id' => $objectId,
            'scope' => json_encode(['module' => 'INITIATIVE', 'condition_id' => $objectId], JSON_THROW_ON_ERROR),
            'reason' => $reason,
            'correlation_id' => (string) Str::uuid(),
            'occurred_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

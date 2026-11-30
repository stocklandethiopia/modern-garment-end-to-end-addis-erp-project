<?php

declare(strict_types=1);

namespace App\Http\Controllers\Merchandising;

use App\Http\Controllers\Controller;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MarketInsightReviewController extends Controller
{
    public function store(
        string $insightId,
        Request $request,
        TenantContext $tenantContext,
    ): JsonResponse {
        abort_unless($tenantContext->canAdministerTenant(), 403, 'Only a tenant owner or administrator may review market insight evidence.');

        $data = $request->validate([
            'decision' => ['required', Rule::in(['VALIDATE', 'REJECT', 'REVOKE'])],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
            'permitted_use_evidence_reference' => ['nullable', 'string', 'min:5', 'max:1000'],
            'permitted_use_confirmed' => ['required', 'boolean'],
            'privacy_purpose_confirmed' => ['required', 'boolean'],
            'idempotency_key' => ['required', 'string', 'min:8', 'max:160', 'regex:/^[A-Za-z0-9._:-]+$/'],
        ]);

        $decision = $data['decision'];
        $reason = trim($data['reason']);
        $reference = isset($data['permitted_use_evidence_reference'])
            ? trim($data['permitted_use_evidence_reference'])
            : null;
        $permittedUseConfirmed = (bool) $data['permitted_use_confirmed'];
        $privacyPurposeConfirmed = (bool) $data['privacy_purpose_confirmed'];
        $idempotencyKey = trim($data['idempotency_key']);

        if ($decision === 'VALIDATE') {
            abort_unless(
                $reference !== null
                    && $reference !== ''
                    && $permittedUseConfirmed
                    && $privacyPurposeConfirmed,
                422,
                'Validation requires a permitted-use evidence reference and explicit permitted-use and privacy-purpose confirmation.',
            );
        }

        $tenantId = $tenantContext->tenantId();
        $actorId = (string) $request->user()->getAuthIdentifier();
        $payload = [
            'tenant_id' => $tenantId,
            'market_insight_id' => $insightId,
            'decision' => $decision,
            'reason' => $reason,
            'permitted_use_evidence_reference' => $reference,
            'permitted_use_confirmed' => $permittedUseConfirmed,
            'privacy_purpose_confirmed' => $privacyPurposeConfirmed,
            'reviewed_by' => $actorId,
        ];
        ksort($payload);
        $payloadHash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));

        $result = DB::transaction(function () use (
            $tenantId,
            $insightId,
            $actorId,
            $decision,
            $reason,
            $reference,
            $permittedUseConfirmed,
            $privacyPurposeConfirmed,
            $idempotencyKey,
            $payloadHash,
        ): array {
            DB::selectOne(
                'SELECT pg_advisory_xact_lock(hashtextextended(?, 0))',
                [$tenantId.':market-insight-review-key:'.$idempotencyKey],
            );
            DB::selectOne(
                'SELECT pg_advisory_xact_lock(hashtextextended(?, 0))',
                [$tenantId.':market-insight-review:'.$insightId],
            );

            $insight = DB::table('market_insights')
                ->where('tenant_id', $tenantId)
                ->where('id', $insightId)
                ->first();

            abort_if($insight === null, 404);
            abort_unless(
                $insight->analyst_user_id !== $actorId,
                403,
                'The market insight analyst cannot approve or reject their own evidence.',
            );

            $existing = DB::table('market_insight_reviews')
                ->where('tenant_id', $tenantId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                abort_unless(
                    hash_equals($existing->payload_sha256, $payloadHash),
                    409,
                    'This review idempotency key was already used with a different decision or payload.',
                );

                return ['review' => $existing, 'deduplicated' => true];
            }

            $latest = DB::table('market_insight_reviews')
                ->where('tenant_id', $tenantId)
                ->where('market_insight_id', $insightId)
                ->orderByDesc('review_no')
                ->first();

            if ($decision === 'REVOKE') {
                abort_unless(
                    $latest !== null && $latest->decision === 'VALIDATE',
                    422,
                    'Only currently validated market insight evidence can be revoked.',
                );
            }

            $reviewNo = $latest === null ? 1 : ((int) $latest->review_no + 1);
            $now = now();
            $reviewId = (string) Str::uuid();

            DB::table('market_insight_reviews')->insert([
                'id' => $reviewId,
                'tenant_id' => $tenantId,
                'market_insight_id' => $insightId,
                'review_no' => $reviewNo,
                'decision' => $decision,
                'reason' => $reason,
                'permitted_use_evidence_reference' => $reference,
                'permitted_use_confirmed' => $permittedUseConfirmed,
                'privacy_purpose_confirmed' => $privacyPurposeConfirmed,
                'reviewed_by' => $actorId,
                'idempotency_key' => $idempotencyKey,
                'payload_sha256' => $payloadHash,
                'reviewed_at' => $now,
                'created_at' => $now,
            ]);

            DB::table('audit_events')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'actor_user_id' => $actorId,
                'action' => 'MARKET_INSIGHT_REVIEW_RECORDED',
                'object_type' => 'MARKET_INSIGHT',
                'object_id' => $insightId,
                'scope' => json_encode([
                    'review_id' => $reviewId,
                    'review_no' => $reviewNo,
                    'decision' => $decision,
                    'permitted_use_confirmed' => $permittedUseConfirmed,
                    'privacy_purpose_confirmed' => $privacyPurposeConfirmed,
                ], JSON_THROW_ON_ERROR),
                'reason' => $reason,
                'correlation_id' => (string) Str::uuid(),
                'occurred_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return [
                'review' => DB::table('market_insight_reviews')
                    ->where('tenant_id', $tenantId)
                    ->where('id', $reviewId)
                    ->first(),
                'deduplicated' => false,
            ];
        }, 3);

        return response()->json([
            'data' => $result['review'],
            'deduplicated' => $result['deduplicated'],
        ], $result['deduplicated'] ? 200 : 201);
    }
}

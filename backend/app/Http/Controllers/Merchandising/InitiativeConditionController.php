<?php

namespace App\Http\Controllers\Merchandising;

use App\Http\Controllers\Controller;
use App\Services\Integration\DocumentIntegrationService;
use App\Services\Merchandising\InitiativeConditionService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InitiativeConditionController extends Controller
{
    public function submitEvidence(
        Request $request,
        string $initiativeId,
        string $conditionId,
        TenantContext $tenantContext,
        InitiativeConditionService $conditions,
        DocumentIntegrationService $documents,
    ): JsonResponse {
        $data = $request->validate([
            'evidence_reference' => ['required', 'string', 'min:3', 'max:1000'],
            'evidence_summary' => ['required', 'string', 'min:10', 'max:5000'],
            'submission_reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        return response()->json([
            'data' => $conditions->submitEvidence(
                $tenantContext->tenantId(),
                $initiativeId,
                $conditionId,
                (string) $request->user()->getAuthIdentifier(),
                $data,
                $documents,
            ),
        ]);
    }

    public function decide(
        Request $request,
        string $initiativeId,
        string $conditionId,
        TenantContext $tenantContext,
        InitiativeConditionService $conditions,
        DocumentIntegrationService $documents,
    ): JsonResponse {
        abort_unless($tenantContext->canAdministerTenant(), 403, 'Tenant owner or admin approval is required.');

        $data = $request->validate([
            'decision' => ['required', 'in:VERIFY,RETURN'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        return response()->json([
            'data' => $conditions->decide(
                $tenantContext->tenantId(),
                $initiativeId,
                $conditionId,
                (string) $request->user()->getAuthIdentifier(),
                $data['decision'],
                $data['reason'],
                $documents,
            ),
        ]);
    }
}

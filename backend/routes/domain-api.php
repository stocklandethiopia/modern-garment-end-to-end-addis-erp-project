<?php

use App\Http\Controllers\Agents\AgentGovernanceController;
use App\Http\Controllers\Distribution\FinishedGoodsController;
use App\Http\Controllers\Enterprise\AccessScopeController;
use App\Http\Controllers\Enterprise\EnterpriseOrganizationController;
use App\Http\Controllers\Enterprise\PlatformAdministrationController;
use App\Http\Controllers\Enterprise\PlatformOperatorGrantController;
use App\Http\Controllers\Enterprise\TenantDomainRoleAssignmentController;
use App\Http\Controllers\Enterprise\TenantEntitlementController;
use App\Http\Controllers\Enterprise\TenantOwnershipController;
use App\Http\Controllers\Finance\FinanceControlController;
use App\Http\Controllers\Integration\DocumentIntegrationController;
use App\Http\Controllers\Localization\RegulatorySourceGovernanceController;
use App\Http\Controllers\Manufacturing\ManufacturingController;
use App\Http\Controllers\Planning\IndustrialEngineeringController;
use App\Http\Controllers\Quality\QualityController;
use App\Http\Controllers\Sourcing\SourcingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'token.ability:erp:access', 'identity.context'])
    ->prefix('v1/platform')
    ->group(function (): void {
        Route::get('/context', [PlatformAdministrationController::class, 'context']);
        Route::get('/tenants', [PlatformAdministrationController::class, 'index']);
        Route::patch('/tenants/{tenantId}/lifecycle', [PlatformAdministrationController::class, 'changeLifecycle']);
        Route::put('/tenants/{tenantId}/entitlements', [PlatformAdministrationController::class, 'updateEntitlements']);
        Route::get('/operators/grants', [PlatformOperatorGrantController::class, 'index']);
        Route::post('/operators/grants', [PlatformOperatorGrantController::class, 'store'])->middleware('throttle:10,1');
        Route::post('/operators/grants/{grantId}/approve', [PlatformOperatorGrantController::class, 'approve'])->middleware('throttle:10,1');
        Route::post('/operators/grants/{grantId}/revoke', [PlatformOperatorGrantController::class, 'revoke'])->middleware('throttle:10,1');
    });

Route::middleware(['auth:sanctum', 'token.ability:erp:access', 'tenant.context'])->prefix('v1')->group(function (): void {
    Route::prefix('enterprise')->group(function (): void {
        Route::get('/members/{userId}/access-scopes', [AccessScopeController::class, 'index']);
        Route::put('/members/{userId}/access-scope-mode', [AccessScopeController::class, 'setMode']);
        Route::post('/members/{userId}/access-scopes', [AccessScopeController::class, 'grant']);
        Route::post('/members/{userId}/access-scopes/{grantId}/revoke', [AccessScopeController::class, 'revoke']);
        Route::get('/organization-units', [EnterpriseOrganizationController::class, 'units']);
        Route::post('/organization-units', [EnterpriseOrganizationController::class, 'storeUnit']);
        Route::get('/organization-units/{unitId}/manager-assignments', [EnterpriseOrganizationController::class, 'managerAssignments']);
        Route::post('/organization-units/{unitId}/manager-assignments', [EnterpriseOrganizationController::class, 'assignUnitManager']);
        Route::get('/job-positions', [EnterpriseOrganizationController::class, 'positions']);
        Route::post('/job-positions', [EnterpriseOrganizationController::class, 'storePosition']);
        Route::get('/position-reporting-relations', [EnterpriseOrganizationController::class, 'reportingRelations']);
        Route::post('/position-reporting-relations', [EnterpriseOrganizationController::class, 'storeReportingRelation']);
    });

    Route::prefix('enterprise/ownership')->group(function (): void {
        Route::post('/transfer', [TenantOwnershipController::class, 'transfer']);
    });
    Route::post('/enterprise/membership/leave', [TenantOwnershipController::class, 'leave']);

    Route::get('/tenant/entitlements', [TenantEntitlementController::class, 'show']);

    Route::prefix('enterprise/domain-role-assignments')->group(function (): void {
        Route::get('/', [TenantDomainRoleAssignmentController::class, 'index']);
        Route::post('/', [TenantDomainRoleAssignmentController::class, 'store']);
        Route::post('/{assignmentId}/approve', [TenantDomainRoleAssignmentController::class, 'approve']);
        Route::post('/{assignmentId}/revoke', [TenantDomainRoleAssignmentController::class, 'revoke']);
    });
    Route::prefix('sourcing')->group(function (): void {
        Route::post('/suppliers', [SourcingController::class, 'storeSupplier']);
        Route::post('/suppliers/{supplierId}/approve', [SourcingController::class, 'approveSupplier']);
        Route::post('/purchase-orders', [SourcingController::class, 'storePurchaseOrder']);
        Route::post('/purchase-orders/{orderId}/submit', [SourcingController::class, 'submitPurchaseOrder']);
        Route::post('/purchase-orders/{orderId}/decision', [SourcingController::class, 'decidePurchaseOrder']);
        Route::post('/purchase-orders/{orderId}/send', [SourcingController::class, 'markPurchaseOrderSent']);
        Route::post('/goods-receipts', [SourcingController::class, 'recordGoodsReceipt']);
        Route::post('/goods-receipt-lines/{receiptLineId}/materialize', [SourcingController::class, 'materializeReceiptLine']);
    });

    Route::prefix('quality')->group(function (): void {
        Route::post('/inspections', [QualityController::class, 'storeInspection']);
        Route::post('/inspections/{inspectionId}/results', [QualityController::class, 'submitInspectionResult']);
        Route::post('/inspections/{inspectionId}/review', [QualityController::class, 'reviewInspection']);
        Route::post('/nonconformances/{nonconformanceId}/disposition', [QualityController::class, 'setNonconformanceDisposition']);
        Route::post('/corrective-actions/{actionId}/implement', [QualityController::class, 'implementCorrectiveAction']);
        Route::post('/corrective-actions/{actionId}/effectiveness-review', [QualityController::class, 'verifyCorrectiveAction']);
        Route::post('/nonconformances/{nonconformanceId}/corrective-actions', [QualityController::class, 'createCorrectiveAction']);
        Route::post('/production-operations/{operationId}/release', [QualityController::class, 'releaseProductionOperation']);
        Route::post('/material-lots/{lotId}/release', [QualityController::class, 'releaseMaterial']);
    });

    Route::prefix('distribution')->group(function (): void {
        Route::post('/finished-goods/production-receipts', [FinishedGoodsController::class, 'receiveProductionOutput']);
        Route::post('/finished-goods/{lotId}/release', [FinishedGoodsController::class, 'releaseLot']);
        Route::post('/customer-orders', [FinishedGoodsController::class, 'storeCustomerOrder']);
        Route::post('/customer-orders/{orderId}/credit-decision', [FinishedGoodsController::class, 'recordCreditDecision']);
        Route::post('/credit-decisions/{decisionId}/approve-exception', [FinishedGoodsController::class, 'approveCreditException']);
        Route::post('/customer-orders/{orderId}/confirm', [FinishedGoodsController::class, 'confirmCustomerOrder']);
        Route::post('/order-lines/{lineId}/reservations', [FinishedGoodsController::class, 'reserveOrderLine']);
        Route::post('/reservations/{reservationId}/dispatch', [FinishedGoodsController::class, 'dispatchReservation']);
    });

    Route::prefix('finance')->group(function (): void {
        Route::post('/journals', [FinanceControlController::class, 'storeJournal']);
        Route::post('/journals/{journalId}/submit', [FinanceControlController::class, 'submitJournal']);
        Route::post('/journals/{journalId}/decision', [FinanceControlController::class, 'decideJournal']);
        Route::post('/journals/{journalId}/post', [FinanceControlController::class, 'postJournal']);
        Route::post('/payroll-drafts', [FinanceControlController::class, 'storePayrollDraft']);
        Route::post('/payroll-drafts/{runId}/lines', [FinanceControlController::class, 'addPayrollDraftLine']);
        Route::post('/payroll-drafts/{runId}/submit', [FinanceControlController::class, 'submitPayroll']);
        Route::post('/payroll-drafts/{runId}/professional-decision', [FinanceControlController::class, 'decidePayroll']);
    });

    Route::prefix('regulatory')->group(function (): void {
        Route::get('/authority-catalogue', [RegulatorySourceGovernanceController::class, 'authorityCatalogue']);
        Route::post('/authority-catalogue/import', [RegulatorySourceGovernanceController::class, 'importAuthorityCatalogue'])->middleware('throttle:10,1');
        Route::get('/legal-source-catalogue', [RegulatorySourceGovernanceController::class, 'legalSourceCatalogue']);
        Route::post('/legal-source-catalogue/import', [RegulatorySourceGovernanceController::class, 'importLegalSourceCatalogue'])->middleware('throttle:10,1');
        Route::post('/source-documents/upload', [RegulatorySourceGovernanceController::class, 'uploadSourceDocument'])->middleware('throttle:20,1');
        Route::get('/authorities', [RegulatorySourceGovernanceController::class, 'indexAuthorities']);
        Route::post('/authorities', [RegulatorySourceGovernanceController::class, 'storeAuthority']);
        Route::get('/instruments', [RegulatorySourceGovernanceController::class, 'indexInstruments']);
        Route::post('/instruments', [RegulatorySourceGovernanceController::class, 'storeInstrument']);
        Route::get('/instruments/{instrumentId}/versions', [RegulatorySourceGovernanceController::class, 'indexInstrumentVersions']);
        Route::post('/instruments/{instrumentId}/versions', [RegulatorySourceGovernanceController::class, 'storeInstrumentVersion']);
        Route::get('/instruments/{instrumentId}/versions/{versionId}/monitor', [RegulatorySourceGovernanceController::class, 'showSourceMonitor']);
        Route::put('/instruments/{instrumentId}/versions/{versionId}/monitor', [RegulatorySourceGovernanceController::class, 'configureSourceMonitor']);
        Route::post('/instruments/{versionId}/verify-source', [RegulatorySourceGovernanceController::class, 'verifySource'])->middleware('throttle:20,1');
        Route::get('/instruments/{versionId}/clauses', [RegulatorySourceGovernanceController::class, 'indexClauses']);
        Route::post('/instruments/{versionId}/clauses', [RegulatorySourceGovernanceController::class, 'storeClause']);
        Route::get('/applicability-profiles', [RegulatorySourceGovernanceController::class, 'indexApplicabilityProfiles']);
        Route::post('/instrument-relationships', [RegulatorySourceGovernanceController::class, 'storeRelationship']);
        Route::post('/applicability-profiles', [RegulatorySourceGovernanceController::class, 'storeApplicability']);
        Route::get('/change-proposals', [RegulatorySourceGovernanceController::class, 'indexProposals']);
        Route::post('/change-proposals', [RegulatorySourceGovernanceController::class, 'storeProposal']);
        Route::post('/change-proposals/{proposalId}/submit', [RegulatorySourceGovernanceController::class, 'submitProposal']);
        Route::post('/change-proposals/{proposalId}/review', [RegulatorySourceGovernanceController::class, 'reviewProposal']);
        Route::post('/change-proposals/{proposalId}/approve', [RegulatorySourceGovernanceController::class, 'approveProposal'])->middleware('throttle:10,1');
        Route::post('/change-proposals/{proposalId}/activate', [RegulatorySourceGovernanceController::class, 'activateProposal'])->middleware('throttle:5,1');
        Route::get('/obligations', [RegulatorySourceGovernanceController::class, 'indexObligations']);
        Route::post('/obligations', [RegulatorySourceGovernanceController::class, 'storeObligation']);
        Route::post('/obligations/{obligationId}/occurrences', [RegulatorySourceGovernanceController::class, 'recordOccurrence']);
    });

    Route::prefix('documents')->group(function (): void {
        Route::post('/upload', [DocumentIntegrationController::class, 'uploadFile']);
        Route::post('/', [DocumentIntegrationController::class, 'registerDocument']);
        Route::post('/{documentId}/extraction-runs', [DocumentIntegrationController::class, 'beginExtraction']);
        Route::post('/extraction-runs/{runId}/result', [DocumentIntegrationController::class, 'stageExtractionResult']);
        Route::post('/extraction-runs/{runId}/review', [DocumentIntegrationController::class, 'reviewExtraction']);
    });

    Route::prefix('devices')->group(function (): void {
        Route::post('/scan-events', [DocumentIntegrationController::class, 'recordScan']);
        Route::post('/scan-events/{scanEventId}/resolve', [DocumentIntegrationController::class, 'resolveScan']);
    });

    Route::prefix('agents')->group(function (): void {
        Route::post('/runs', [AgentGovernanceController::class, 'startRun']);
        Route::post('/runs/{runId}/finish', [AgentGovernanceController::class, 'finishRun']);
        Route::post('/action-proposals', [AgentGovernanceController::class, 'proposeAction']);
        Route::post('/action-proposals/{proposalId}/decision', [AgentGovernanceController::class, 'decideAction']);
        Route::post('/action-proposals/{proposalId}/execute', [AgentGovernanceController::class, 'executeApprovedDraft']);
    });

    Route::prefix('planning')->group(function (): void {
        Route::post('/work-centres', [IndustrialEngineeringController::class, 'storeWorkCentre']);
        Route::post('/shifts', [IndustrialEngineeringController::class, 'storeShift']);
        Route::post('/capacity-slots', [IndustrialEngineeringController::class, 'storeCapacitySlot']);
        Route::post('/operation-standards', [IndustrialEngineeringController::class, 'storeOperationStandard']);
        Route::post('/operation-standards/{standardId}/approve', [IndustrialEngineeringController::class, 'approveOperationStandard']);
        Route::post('/production-plans', [IndustrialEngineeringController::class, 'storePlan']);
        Route::post('/production-plans/{planId}/lines', [IndustrialEngineeringController::class, 'addPlanLine']);
        Route::post('/production-plans/{planId}/approve', [IndustrialEngineeringController::class, 'approvePlan']);
    });

    Route::prefix('workforce')->group(function (): void {
        Route::post('/skills', [IndustrialEngineeringController::class, 'recordWorkerSkill']);
        Route::post('/operation-assignments', [IndustrialEngineeringController::class, 'assignWorker']);
        Route::post('/operation-assignments/{assignmentId}/confirm', [IndustrialEngineeringController::class, 'confirmAssignment']);
    });

    Route::prefix('manufacturing')->group(function (): void {
        Route::get('/routes', [ManufacturingController::class, 'indexRoutes']);
        Route::get('/routes/{routeId}', [ManufacturingController::class, 'showRoute']);
        Route::post('/routes', [ManufacturingController::class, 'storeRoute']);
        Route::post('/routes/{routeId}/steps', [ManufacturingController::class, 'addRouteSteps']);
        Route::post('/routes/{routeId}/submit', [ManufacturingController::class, 'submitRoute']);
        Route::post('/routes/{routeId}/decision', [ManufacturingController::class, 'decideRoute']);
        Route::post('/production-orders', [ManufacturingController::class, 'storeProductionOrder']);
        Route::post('/production-orders/{orderId}/release', [ManufacturingController::class, 'releaseProductionOrder']);
        Route::post('/production-orders/{orderId}/start', [ManufacturingController::class, 'startProductionOrder']);
        Route::post('/production-orders/{orderId}/operations/{operationId}/events', [ManufacturingController::class, 'recordOperationEvent']);
    });
});

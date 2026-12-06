<?php

declare(strict_types=1);

namespace App\Http\Controllers\Localization;

use App\Http\Controllers\Controller;
use App\Services\Integration\DocumentIntegrationService;
use App\Services\Localization\RegulatorySourceGovernanceService;
use App\Services\Tenant\TenantContextResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegulatorySourceGovernanceController extends Controller
{
    public function __construct(
        private readonly RegulatorySourceGovernanceService $regulatory,
        private readonly DocumentIntegrationService $documents,
        private readonly TenantContextResolver $tenant,
    ) {}

    public function uploadSourceDocument(Request $request): JsonResponse
    {
        Gate::authorize('regulatory.register-instrument');
        $data = $request->validate([
            'file' => [
                'required',
                'file',
                'max:102400',
                'mimetypes:application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/msword,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv,text/plain,image/jpeg,image/png,image/webp',
            ],
        ]);

        $document = $this->documents->storeUploadedFile(
            $this->tenant->requireTenantId(),
            $this->tenant->requireActorId(),
            $data['file'],
            [
                'document_code' => 'ET-STAT-SOURCE-'.Str::upper(str_replace('-', '', (string) Str::uuid())),
                'document_type' => 'STATUTORY_SOURCE',
                'source_channel' => 'UPLOAD',
                'source_record_type' => 'REGULATORY_SOURCE',
                'access_classification' => 'RESTRICTED',
            ],
        );

        return response()->json(['data' => [
            'id' => $document->id,
            'document_code' => $document->document_code,
            'original_filename' => $document->original_filename,
            'media_type' => $document->media_type,
            'byte_size' => (int) $document->byte_size,
            'sha256' => $document->sha256,
            'classification_status' => $document->classification_status,
            'access_classification' => $document->access_classification,
            'uploaded_at' => $document->uploaded_at,
        ]], 201);
    }

    public function authorityCatalogue(Request $request): JsonResponse
    {
        Gate::authorize('regulatory.view-registry');

        return response()->json(['data' => $this->regulatory->authorityCatalogue(
            $this->tenant->requireTenantId(),
        )]);
    }

    public function importAuthorityCatalogue(Request $request): JsonResponse
    {
        Gate::authorize('regulatory.manage-authorities');
        $data = $request->validate([
            'catalogue_version' => ['required', 'string', 'max:32'],
            'authority_codes' => ['required', 'array', 'min:1', 'max:11'],
            'authority_codes.*' => ['required', 'string', 'max:80', 'distinct'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        return response()->json(['data' => $this->regulatory->importAuthorityCatalogue(
            $this->tenant->requireTenantId(),
            $this->tenant->requireActorId(),
            $data['authority_codes'],
            $data['catalogue_version'],
            $data['reason'],
        )]);
    }


    public function legalSourceCatalogue(Request $request): JsonResponse
    {
        Gate::authorize('regulatory.view-registry');

        return response()->json(['data' => $this->regulatory->legalSourceCatalogue(
            $this->tenant->requireTenantId(),
        )]);
    }

    public function importLegalSourceCatalogue(Request $request): JsonResponse
    {
        Gate::authorize('regulatory.manage-authorities');
        $data = $request->validate([
            'catalogue_version' => ['required', 'string', 'max:32'],
            'source_codes' => ['required', 'array', 'min:1', 'max:50'],
            'source_codes.*' => ['required', 'string', 'max:80', 'distinct'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        return response()->json(['data' => $this->regulatory->importLegalSourceCatalogue(
            $this->tenant->requireTenantId(),
            $this->tenant->requireActorId(),
            $data['source_codes'],
            $data['catalogue_version'],
            $data['reason'],
        )]);
    }

    public function indexAuthorities(Request $request): JsonResponse
    {
        Gate::authorize('regulatory.view-registry');
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'q' => ['sometimes', 'string', 'max:160'],
            'jurisdiction_code' => ['sometimes', 'string', 'max:24'],
            'authority_level' => ['sometimes', Rule::in(['FEDERAL', 'REGIONAL', 'CITY', 'MUNICIPAL', 'PROFESSIONAL', 'STANDARD_BODY', 'OTHER'])],
            'status' => ['sometimes', Rule::in(['ACTIVE', 'INACTIVE'])],
        ]);

        return response()->json($this->regulatory->authorities($this->tenant->requireTenantId(), $filters));
    }

    public function storeAuthority(Request $request): JsonResponse
    {
        Gate::authorize('regulatory.manage-authorities');
        $data = $request->validate([
            'authority_code' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9._-]+$/'],
            'authority_name' => ['required', 'string', 'max:240'],
            'authority_level' => ['required', Rule::in(['FEDERAL', 'REGIONAL', 'CITY', 'MUNICIPAL', 'PROFESSIONAL', 'STANDARD_BODY', 'OTHER'])],
            'jurisdiction_code' => ['required', 'string', 'max:24'],
            'parent_authority_id' => ['nullable', 'uuid'],
            'official_website_url' => ['nullable', 'url:https', 'max:1000'],
            'official_domains' => ['required', 'array', 'min:1', 'max:20'],
            'official_domains.*' => ['required', 'string', 'max:253'],
            'sector_codes' => ['sometimes', 'array', 'max:50'],
            'sector_codes.*' => ['string', 'max:80'],
            'source_hierarchy_level' => ['required', 'integer', 'between:1,6'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        return response()->json(['data' => $this->regulatory->createAuthority(
            $this->tenant->requireTenantId(), $this->tenant->requireActorId(), $data,
        )], 201);
    }

    public function indexInstruments(Request $request): JsonResponse
    {
        Gate::authorize('regulatory.view-registry');
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'authority_id' => ['sometimes', 'uuid'],
            'instrument_type' => ['sometimes', Rule::in(['PROCLAMATION', 'REGULATION', 'DIRECTIVE', 'CIRCULAR', 'NOTICE', 'GAZETTE', 'RULING', 'FORM', 'GUIDANCE', 'STANDARD', 'PERMIT', 'OTHER'])],
            'status' => ['sometimes', Rule::in(['CAPTURED', 'UNDER_REVIEW', 'ACTIVE', 'SUPERSEDED', 'REPEALED', 'REJECTED'])],
            'jurisdiction_code' => ['sometimes', 'string', 'max:24'],
        ]);

        return response()->json($this->regulatory->instruments($this->tenant->requireTenantId(), $filters));
    }

    public function storeInstrument(Request $request): JsonResponse
    {
        Gate::authorize('regulatory.register-instrument');
        $data = $request->validate([
            'authority_id' => ['required', 'uuid'],
            'instrument_code' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
            'instrument_type' => ['required', Rule::in(['PROCLAMATION', 'REGULATION', 'DIRECTIVE', 'CIRCULAR', 'NOTICE', 'GAZETTE', 'RULING', 'FORM', 'GUIDANCE', 'STANDARD', 'PERMIT', 'OTHER'])],
            'instrument_number' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:500'],
            'native_language_code' => ['nullable', 'string', 'max:12'],
            'jurisdiction_code' => ['required', 'string', 'max:24'],
            'issued_on' => ['nullable', 'date_format:Y-m-d'],
            'published_on' => ['nullable', 'date_format:Y-m-d'],
            'source_document_reference' => ['required', 'uuid'],
            'source_sha256' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/i'],
            'source_url' => ['nullable', 'url:https', 'max:2000'],
            'source_observed_at' => ['required', 'date'],
            'effective_from' => ['required', 'date_format:Y-m-d'],
            'effective_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:effective_from'],
            'source_language_code' => ['required', 'string', 'max:12'],
            'version_note' => ['required', 'string', 'min:10', 'max:2000'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        return response()->json(['data' => $this->regulatory->registerInstrument(
            $this->tenant->requireTenantId(), $this->tenant->requireActorId(), $data,
        )], 201);
    }

    public function indexInstrumentVersions(Request $request, string $instrumentId): JsonResponse
    {
        Gate::authorize('regulatory.view-registry');
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        return response()->json($this->regulatory->instrumentVersions(
            $this->tenant->requireTenantId(), $instrumentId, $filters,
        ));
    }

    public function storeInstrumentVersion(Request $request, string $instrumentId): JsonResponse
    {
        Gate::authorize('regulatory.register-instrument');
        $data = $request->validate([
            'source_document_reference' => ['required', 'uuid'],
            'source_sha256' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/i'],
            'source_url' => ['nullable', 'url:https', 'max:2000'],
            'source_observed_at' => ['required', 'date'],
            'publication_date' => ['nullable', 'date_format:Y-m-d'],
            'effective_from' => ['required', 'date_format:Y-m-d'],
            'effective_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:effective_from'],
            'source_language_code' => ['required', 'string', 'max:12'],
            'version_note' => ['required', 'string', 'min:10', 'max:2000'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        return response()->json(['data' => $this->regulatory->addInstrumentVersion(
            $this->tenant->requireTenantId(), $this->tenant->requireActorId(), $instrumentId, $data,
        )], 201);
    }

    public function verifySource(Request $request, string $versionId): JsonResponse
    {
        Gate::authorize('regulatory.verify-source');
        $data = $request->validate([
            'decision' => ['required', Rule::in(['VERIFIED', 'NEEDS_REVIEW', 'REJECTED'])],
            'official_source_confirmed' => ['required', 'boolean'],
            'checksum_confirmed' => ['required', 'boolean'],
            'metadata_complete' => ['required', 'boolean'],
            'qualification_code' => ['required', 'string', 'max:80'],
            'qualification_reference' => ['required', 'string', 'min:5', 'max:180'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        return response()->json(['data' => $this->regulatory->verifySource(
            $this->tenant->requireTenantId(), $this->tenant->requireActorId(), $versionId, $data,
        )], 201);
    }

    public function storeClause(Request $request, string $versionId): JsonResponse
    {
        Gate::authorize('regulatory.register-instrument');
        $data = $request->validate([
            'clause_reference' => ['required', 'string', 'max:120'],
            'clause_heading' => ['nullable', 'string', 'max:300'],
            'source_page' => ['nullable', 'integer', 'min:1'],
            'paragraph_locator' => ['nullable', 'string', 'max:300'],
            'excerpt_text' => ['required', 'string', 'min:1', 'max:12000'],
            'excerpt_sha256' => ['nullable', 'string', 'regex:/^[a-f0-9]{64}$/i'],
            'language_code' => ['required', 'string', 'max:12'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        return response()->json(['data' => $this->regulatory->recordClause(
            $this->tenant->requireTenantId(), $this->tenant->requireActorId(), $versionId, $data,
        )], 201);
    }

    public function storeRelationship(Request $request): JsonResponse
    {
        Gate::authorize('regulatory.register-instrument');
        $data = $request->validate([
            'instrument_version_id' => ['required', 'uuid'],
            'related_instrument_version_id' => ['required', 'uuid', 'different:instrument_version_id'],
            'relationship_type' => ['required', Rule::in(['AMENDS', 'REPEALS', 'SUPERSEDES', 'IMPLEMENTS', 'INTERPRETS', 'CORRECTS', 'REPLACES'])],
            'reason' => ['required', 'string', 'min:10', 'max:1200'],
        ]);

        return response()->json(['data' => $this->regulatory->relateVersions(
            $this->tenant->requireTenantId(), $this->tenant->requireActorId(), $data,
        )], 201);
    }

    public function storeApplicability(Request $request): JsonResponse
    {
        Gate::authorize('regulatory.decide-applicability');
        $data = $request->validate([
            'profile_code' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
            'revision_number' => ['required', 'integer', 'min:1'],
            'instrument_version_id' => ['required', 'uuid'],
            'clause_id' => ['nullable', 'uuid'],
            'legal_entity_id' => ['nullable', 'uuid'],
            'business_site_id' => ['nullable', 'uuid'],
            'activity_code' => ['nullable', 'string', 'max:100'],
            'transaction_type' => ['nullable', 'string', 'max:100'],
            'taxpayer_category' => ['nullable', 'string', 'max:100'],
            'worker_category' => ['nullable', 'string', 'max:100'],
            'product_category' => ['nullable', 'string', 'max:100'],
            'jurisdiction_code' => ['required', 'string', 'max:24'],
            'region_code' => ['nullable', 'string', 'max:80'],
            'city_code' => ['nullable', 'string', 'max:80'],
            'determination' => ['required', Rule::in(['APPLIES', 'NOT_APPLICABLE', 'REVIEW_REQUIRED', 'CONFLICT'])],
            'factual_basis' => ['required', 'array', 'min:1'],
            'basis_summary' => ['required', 'string', 'min:10', 'max:3000'],
            'effective_from' => ['required', 'date_format:Y-m-d'],
            'effective_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:effective_from'],
            'supersedes_profile_id' => ['nullable', 'uuid'],
        ]);

        return response()->json(['data' => $this->regulatory->decideApplicability(
            $this->tenant->requireTenantId(), $this->tenant->requireActorId(), $data,
        )], 201);
    }

    public function indexClauses(Request $request, string $versionId): JsonResponse
    {
        Gate::authorize('regulatory.view-registry');
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        return response()->json($this->regulatory->clauses(
            $this->tenant->requireTenantId(), $versionId, $filters,
        ));
    }

    public function indexApplicabilityProfiles(Request $request): JsonResponse
    {
        Gate::authorize('regulatory.view-registry');
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'instrument_version_id' => ['sometimes', 'uuid'],
            'legal_entity_id' => ['sometimes', 'uuid'],
            'business_site_id' => ['sometimes', 'uuid'],
            'determination' => ['sometimes', Rule::in(['APPLIES', 'NOT_APPLICABLE', 'REVIEW_REQUIRED', 'CONFLICT'])],
            'jurisdiction_code' => ['sometimes', 'string', 'max:24'],
        ]);

        return response()->json($this->regulatory->applicabilityProfiles(
            $this->tenant->requireTenantId(), $filters,
        ));
    }

    public function indexProposals(Request $request): JsonResponse
    {
        Gate::authorize('regulatory.view-registry');
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'status' => ['sometimes', Rule::in(['DRAFT', 'SUBMITTED', 'APPROVED', 'REJECTED', 'DEFERRED', 'ACTIVATED', 'WITHDRAWN'])],
            'rule_domain' => ['sometimes', Rule::in(['INCOME_TAX', 'VAT', 'WITHHOLDING', 'PENSION', 'CUSTOMS', 'FOREIGN_EXCHANGE', 'LABOUR', 'OTHER'])],
            'proposal_type' => ['sometimes', Rule::in(['NEW_RULE', 'AMENDMENT', 'REPEAL', 'INTERPRETATION', 'SUSPENSION'])],
        ]);

        return response()->json($this->regulatory->proposals($this->tenant->requireTenantId(), $filters));
    }

    public function storeProposal(Request $request): JsonResponse
    {
        Gate::authorize('regulatory.propose-change');
        $data = $request->validate([
            'proposal_code' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
            'proposal_type' => ['required', Rule::in(['NEW_RULE', 'AMENDMENT', 'REPEAL', 'INTERPRETATION', 'SUSPENSION'])],
            'title' => ['required', 'string', 'max:400'],
            'rationale' => ['required', 'string', 'min:10', 'max:4000'],
            'instrument_version_id' => ['required', 'uuid'],
            'clause_id' => ['required', 'uuid'],
            'applicability_profile_id' => ['required', 'uuid'],
            'rule_domain' => ['required', Rule::in(['INCOME_TAX', 'VAT', 'WITHHOLDING', 'PENSION', 'CUSTOMS', 'FOREIGN_EXCHANGE', 'LABOUR', 'OTHER'])],
            'rule_code' => ['required', 'string', 'max:100'],
            'proposed_rule_payload' => ['required', 'array', 'min:1'],
            'effective_from' => ['required', 'date_format:Y-m-d'],
            'effective_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:effective_from'],
            'impact_summary' => ['required', 'string', 'min:10', 'max:4000'],
            'test_vectors' => ['required', 'array', 'min:1', 'max:500'],
            'test_vectors.*' => ['required', 'array', 'min:1'],
            'impacts' => ['required', 'array', 'min:1', 'max:100'],
            'impacts.*.bounded_context' => ['required', 'string', 'max:80'],
            'impacts.*.transaction_type' => ['nullable', 'string', 'max:100'],
            'impacts.*.impacted_operation' => ['nullable', 'string', 'max:120'],
            'impacts.*.risk_level' => ['required', Rule::in(['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'])],
            'impacts.*.impact_description' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        return response()->json(['data' => $this->regulatory->createProposal(
            $this->tenant->requireTenantId(), $this->tenant->requireActorId(), $data,
        )], 201);
    }

    public function submitProposal(Request $request, string $proposalId): JsonResponse
    {
        Gate::authorize('regulatory.propose-change');
        $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']]);

        return response()->json(['data' => $this->regulatory->submitProposal(
            $this->tenant->requireTenantId(), $this->tenant->requireActorId(), $proposalId, $request->string('reason')->toString(),
        )]);
    }

    public function reviewProposal(Request $request, string $proposalId): JsonResponse
    {
        Gate::authorize('regulatory.review-change');
        $data = $request->validate([
            'decision' => ['required', Rule::in(['ACCEPT', 'REJECT', 'REQUEST_CHANGES', 'DEFER'])],
            'qualification_code' => ['required', 'string', 'max:80'],
            'qualification_reference' => ['required', 'string', 'min:5', 'max:180'],
            'source_text_verified' => ['required', 'boolean'],
            'applicability_verified' => ['required', 'boolean'],
            'impact_mapping_reviewed' => ['required', 'boolean'],
            'test_vectors_reviewed' => ['required', 'boolean'],
            'decision_reason' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        return response()->json(['data' => $this->regulatory->reviewProposal(
            $this->tenant->requireTenantId(), $this->tenant->requireActorId(), $proposalId, $data,
        )], 201);
    }

    public function approveProposal(Request $request, string $proposalId): JsonResponse
    {
        Gate::authorize('regulatory.approve-change');
        $data = $request->validate([
            'approval_reference' => ['required', 'string', 'min:5', 'max:180'],
            'reason' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        return response()->json(['data' => $this->regulatory->approveProposal(
            $this->tenant->requireTenantId(), $this->tenant->requireActorId(), $proposalId,
            $data['approval_reference'], $data['reason'],
        )], 201);
    }

    public function activateProposal(Request $request, string $proposalId): JsonResponse
    {
        Gate::authorize('regulatory.activate-rule');
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:3000']]);

        return response()->json(['data' => $this->regulatory->activateRule(
            $this->tenant->requireTenantId(), $this->tenant->requireActorId(), $proposalId, $data['reason'],
        )]);
    }

    public function indexObligations(Request $request): JsonResponse
    {
        Gate::authorize('regulatory.view-registry');
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'status' => ['sometimes', Rule::in(['ACTIVE', 'SUSPENDED', 'COMPLETED', 'SUPERSEDED'])],
            'responsible_role_code' => ['sometimes', 'string', 'max:80'],
            'frequency_code' => ['sometimes', Rule::in(['ONE_TIME', 'DAILY', 'WEEKLY', 'MONTHLY', 'QUARTERLY', 'ANNUAL', 'EVENT_BASED'])],
        ]);

        return response()->json($this->regulatory->obligations($this->tenant->requireTenantId(), $filters));
    }

    public function storeObligation(Request $request): JsonResponse
    {
        Gate::authorize('regulatory.manage-obligations');
        $data = $request->validate([
            'obligation_code' => ['required', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:400'],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
            'instrument_version_id' => ['required', 'uuid'],
            'clause_id' => ['required', 'uuid'],
            'applicability_profile_id' => ['required', 'uuid'],
            'responsible_role_code' => ['required', 'string', 'max:80'],
            'responsible_user_id' => ['nullable', 'uuid'],
            'frequency_code' => ['required', Rule::in(['ONE_TIME', 'DAILY', 'WEEKLY', 'MONTHLY', 'QUARTERLY', 'ANNUAL', 'EVENT_BASED'])],
            'due_rule' => ['required', 'array', 'min:1'],
            'effective_from' => ['required', 'date_format:Y-m-d'],
            'effective_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:effective_from'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        return response()->json(['data' => $this->regulatory->createObligation(
            $this->tenant->requireTenantId(), $this->tenant->requireActorId(), $data,
        )], 201);
    }

    public function showSourceMonitor(string $instrumentId, string $versionId): JsonResponse
    {
        Gate::authorize('regulatory.view-registry');

        return response()->json(['data' => $this->regulatory->sourceMonitor(
            $this->tenant->requireTenantId(),
            $instrumentId,
            $versionId,
        )]);
    }

    public function configureSourceMonitor(Request $request, string $instrumentId, string $versionId): JsonResponse
    {
        Gate::authorize('regulatory.manage-authorities');
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'interval_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        return response()->json(['data' => $this->regulatory->configureSourceMonitor(
            $this->tenant->requireTenantId(),
            $this->tenant->requireActorId(),
            $instrumentId,
            $versionId,
            $data,
        )]);
    }

    public function recordOccurrence(Request $request, string $obligationId): JsonResponse
    {
        Gate::authorize('regulatory.record-obligation-evidence');
        $data = $request->validate([
            'period_key' => ['required', 'string', 'max:80'],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'status' => ['sometimes', Rule::in(['OPEN', 'OVERDUE', 'SUBMITTED', 'COMPLETED', 'WAIVED'])],
            'evidence_document_reference' => ['nullable', 'uuid'],
            'submission_reference' => ['nullable', 'string', 'max:180'],
            'waiver_reason' => ['nullable', 'string', 'min:10', 'max:2000'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        return response()->json(['data' => $this->regulatory->recordOccurrence(
            $this->tenant->requireTenantId(), $this->tenant->requireActorId(), $obligationId, $data,
        )], 201);
    }
}

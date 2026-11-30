<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('WP-02 regulatory governance requires PostgreSQL 18 and forced Row-Level Security.');
        }

        DB::unprepared(<<<'SQL'
ALTER TABLE public.tenant_domain_role_assignments
    DROP CONSTRAINT IF EXISTS tenant_domain_role_assignments_role_code_check;
ALTER TABLE public.tenant_domain_role_assignments
    ADD CONSTRAINT tenant_domain_role_assignments_role_code_check CHECK (role_code IN (
        'PROCUREMENT_MANAGER','SOURCING_MANAGER','SUPPLIER_QUALITY_MANAGER','PROCUREMENT_OFFICER','PROCUREMENT_APPROVER',
        'WAREHOUSE_MANAGER','WAREHOUSE_RECEIVER','INVENTORY_MANAGER','MATERIAL_CONTROLLER','INVENTORY_OPERATOR',
        'QUALITY_INSPECTOR','QUALITY_MANAGER','QUALITY_HEAD','PROCESS_IMPROVEMENT_MANAGER','ASSIGNED_ACTION_OWNER',
        'INDUSTRIAL_ENGINEER','IE_MANAGER','PRODUCT_ENGINEERING_MANAGER','FACTORY_MANAGER',
        'PRODUCTION_PLANNER','PRODUCTION_MANAGER','PRODUCTION_SUPERVISOR','LINE_SUPERVISOR','FACTORY_OPERATOR',
        'MAINTENANCE_MANAGER','SKILLS_ASSESSOR','TRAINING_MANAGER','HR_MANAGER',
        'SALES_MANAGER','WHOLESALE_MANAGER','RETAIL_MANAGER','STORE_MANAGER','CREDIT_CONTROLLER',
        'CREDIT_MANAGER','FINANCE_MANAGER','FINANCE_DIRECTOR','FINANCIAL_CONTROLLER','CHIEF_ACCOUNTANT','ACCOUNTANT',
        'PAYROLL_MANAGER','HR_DIRECTOR','LEGAL_COUNSEL','DOCUMENT_CONTROLLER','DEPARTMENT_MANAGER',
        'BUSINESS_USER','DOMAIN_APPROVER','DOMAIN_MANAGER','PROCESS_OWNER','ORDER_FULFILMENT_MANAGER',
        'DISTRIBUTION_MANAGER','LOGISTICS_MANAGER','STORE_OPERATOR',
        'ETHIOPIA_COMPLIANCE_OWNER','REGULATORY_RESEARCHER','TAX_REVIEWER',
        'CUSTOMS_REVIEWER','HR_COMPLIANCE','STATUTORY_ACTIVATOR','COMPLIANCE_AUDITOR'
    ));

CREATE TABLE public.regulatory_authorities (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    authority_code varchar(80) NOT NULL,
    authority_name varchar(240) NOT NULL,
    authority_level varchar(24) NOT NULL CHECK (authority_level IN (
        'FEDERAL','REGIONAL','CITY','MUNICIPAL','PROFESSIONAL','STANDARD_BODY','OTHER'
    )),
    jurisdiction_code varchar(24) NOT NULL,
    parent_authority_id uuid,
    official_website_url varchar(1000),
    official_domains jsonb NOT NULL DEFAULT '[]'::jsonb,
    sector_codes jsonb NOT NULL DEFAULT '[]'::jsonb,
    source_hierarchy_level smallint NOT NULL DEFAULT 1 CHECK (source_hierarchy_level BETWEEN 1 AND 6),
    status varchar(16) NOT NULL DEFAULT 'ACTIVE' CHECK (status IN ('ACTIVE','INACTIVE')),
    created_by uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    created_at timestamptz NOT NULL,
    updated_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, authority_code),
    FOREIGN KEY (tenant_id, parent_authority_id)
        REFERENCES public.regulatory_authorities(tenant_id, id) ON DELETE RESTRICT,
    CHECK (jsonb_typeof(official_domains) = 'array'),
    CHECK (jsonb_typeof(sector_codes) = 'array')
);
CREATE INDEX regulatory_authorities_jurisdiction_idx
    ON public.regulatory_authorities (tenant_id, jurisdiction_code, authority_level, status);

CREATE TABLE public.regulatory_instruments (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    authority_id uuid NOT NULL,
    instrument_code varchar(100) NOT NULL,
    instrument_type varchar(32) NOT NULL CHECK (instrument_type IN (
        'PROCLAMATION','REGULATION','DIRECTIVE','CIRCULAR','NOTICE','GAZETTE',
        'RULING','FORM','GUIDANCE','STANDARD','PERMIT','OTHER'
    )),
    instrument_number varchar(120) NOT NULL,
    title varchar(500) NOT NULL,
    native_language_code varchar(12),
    jurisdiction_code varchar(24) NOT NULL,
    issued_on date,
    published_on date,
    status varchar(20) NOT NULL DEFAULT 'CAPTURED' CHECK (status IN (
        'CAPTURED','UNDER_REVIEW','ACTIVE','SUPERSEDED','REPEALED','REJECTED'
    )),
    created_by uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    created_at timestamptz NOT NULL,
    updated_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, instrument_code),
    UNIQUE (tenant_id, authority_id, instrument_type, instrument_number),
    FOREIGN KEY (tenant_id, authority_id)
        REFERENCES public.regulatory_authorities(tenant_id, id) ON DELETE RESTRICT,
    CHECK (issued_on IS NULL OR published_on IS NULL OR published_on >= issued_on)
);
CREATE INDEX regulatory_instruments_authority_idx
    ON public.regulatory_instruments (tenant_id, authority_id, status, instrument_type);

CREATE TABLE public.regulatory_instrument_versions (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    instrument_id uuid NOT NULL,
    version_number integer NOT NULL CHECK (version_number > 0),
    source_document_reference uuid NOT NULL,
    source_url varchar(2000),
    source_sha256 char(64) NOT NULL CHECK (source_sha256 ~ '^[0-9a-f]{64}$'),
    source_observed_at timestamptz NOT NULL,
    publication_date date,
    effective_from date NOT NULL,
    effective_to date,
    source_language_code varchar(12) NOT NULL,
    version_note varchar(2000) NOT NULL,
    recorded_by uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    created_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, instrument_id, version_number),
    FOREIGN KEY (tenant_id, instrument_id)
        REFERENCES public.regulatory_instruments(tenant_id, id) ON DELETE RESTRICT,
    FOREIGN KEY (tenant_id, source_document_reference)
        REFERENCES public.document_assets(tenant_id, id) ON DELETE RESTRICT,
    CHECK (effective_to IS NULL OR effective_to >= effective_from)
);
CREATE INDEX regulatory_instrument_versions_effective_idx
    ON public.regulatory_instrument_versions (tenant_id, instrument_id, effective_from, effective_to);

CREATE TABLE public.regulatory_source_verifications (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    instrument_version_id uuid NOT NULL,
    verification_sequence bigint NOT NULL CHECK (verification_sequence > 0),
    decision varchar(20) NOT NULL CHECK (decision IN ('VERIFIED','NEEDS_REVIEW','REJECTED')),
    official_source_confirmed boolean NOT NULL DEFAULT false,
    checksum_confirmed boolean NOT NULL DEFAULT false,
    metadata_complete boolean NOT NULL DEFAULT false,
    qualification_code varchar(80) NOT NULL,
    qualification_reference varchar(180) NOT NULL,
    reason varchar(2000) NOT NULL,
    verified_by uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    verified_at timestamptz NOT NULL,
    created_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, instrument_version_id, verification_sequence),
    FOREIGN KEY (tenant_id, instrument_version_id)
        REFERENCES public.regulatory_instrument_versions(tenant_id, id) ON DELETE RESTRICT,
    CHECK (length(btrim(reason)) >= 10),
    CHECK (
        decision <> 'VERIFIED'
        OR (
            official_source_confirmed = true
            AND checksum_confirmed = true
            AND metadata_complete = true
            AND length(btrim(qualification_reference)) >= 5
        )
    )
);
CREATE INDEX regulatory_source_verifications_latest_idx
    ON public.regulatory_source_verifications (tenant_id, instrument_version_id, verification_sequence DESC);

CREATE TABLE public.regulatory_clauses (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    instrument_version_id uuid NOT NULL,
    clause_reference varchar(120) NOT NULL,
    clause_heading varchar(300),
    source_page integer,
    paragraph_locator varchar(300),
    excerpt_text text NOT NULL,
    excerpt_sha256 char(64) NOT NULL CHECK (excerpt_sha256 ~ '^[0-9a-f]{64}$'),
    language_code varchar(12) NOT NULL,
    recorded_by uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    created_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, instrument_version_id, clause_reference),
    FOREIGN KEY (tenant_id, instrument_version_id)
        REFERENCES public.regulatory_instrument_versions(tenant_id, id) ON DELETE RESTRICT,
    CHECK (source_page IS NULL OR source_page > 0),
    CHECK (length(btrim(excerpt_text)) BETWEEN 1 AND 12000)
);
CREATE INDEX regulatory_clauses_version_idx
    ON public.regulatory_clauses (tenant_id, instrument_version_id, clause_reference);

CREATE TABLE public.regulatory_instrument_relationships (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    instrument_version_id uuid NOT NULL,
    related_instrument_version_id uuid NOT NULL,
    relationship_type varchar(24) NOT NULL CHECK (relationship_type IN (
        'AMENDS','REPEALS','SUPERSEDES','IMPLEMENTS','INTERPRETS','CORRECTS','REPLACES'
    )),
    reason varchar(1200) NOT NULL,
    recorded_by uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    created_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, instrument_version_id, related_instrument_version_id, relationship_type),
    FOREIGN KEY (tenant_id, instrument_version_id)
        REFERENCES public.regulatory_instrument_versions(tenant_id, id) ON DELETE RESTRICT,
    FOREIGN KEY (tenant_id, related_instrument_version_id)
        REFERENCES public.regulatory_instrument_versions(tenant_id, id) ON DELETE RESTRICT,
    CHECK (instrument_version_id <> related_instrument_version_id),
    CHECK (length(btrim(reason)) >= 10)
);

CREATE TABLE public.regulatory_applicability_profiles (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    profile_code varchar(100) NOT NULL,
    revision_number integer NOT NULL CHECK (revision_number > 0),
    instrument_version_id uuid NOT NULL,
    clause_id uuid,
    legal_entity_id uuid,
    business_site_id uuid,
    activity_code varchar(100),
    transaction_type varchar(100),
    taxpayer_category varchar(100),
    worker_category varchar(100),
    product_category varchar(100),
    jurisdiction_code varchar(24) NOT NULL,
    region_code varchar(80),
    city_code varchar(80),
    determination varchar(24) NOT NULL CHECK (determination IN (
        'APPLIES','NOT_APPLICABLE','REVIEW_REQUIRED','CONFLICT'
    )),
    factual_basis jsonb NOT NULL DEFAULT '{}'::jsonb,
    basis_summary varchar(3000) NOT NULL,
    basis_sha256 char(64) NOT NULL CHECK (basis_sha256 ~ '^[0-9a-f]{64}$'),
    reviewed_by uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    reviewed_at timestamptz NOT NULL,
    effective_from date NOT NULL,
    effective_to date,
    supersedes_profile_id uuid,
    created_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, profile_code, revision_number),
    FOREIGN KEY (tenant_id, instrument_version_id)
        REFERENCES public.regulatory_instrument_versions(tenant_id, id) ON DELETE RESTRICT,
    FOREIGN KEY (tenant_id, clause_id)
        REFERENCES public.regulatory_clauses(tenant_id, id) ON DELETE RESTRICT,
    FOREIGN KEY (tenant_id, legal_entity_id)
        REFERENCES public.legal_entities(tenant_id, id) ON DELETE RESTRICT,
    FOREIGN KEY (tenant_id, business_site_id, legal_entity_id)
        REFERENCES public.business_sites(tenant_id, id, legal_entity_id) ON DELETE RESTRICT,
    FOREIGN KEY (tenant_id, supersedes_profile_id)
        REFERENCES public.regulatory_applicability_profiles(tenant_id, id) ON DELETE RESTRICT,
    CHECK (business_site_id IS NULL OR legal_entity_id IS NOT NULL),
    CHECK (effective_to IS NULL OR effective_to >= effective_from),
    CHECK (length(btrim(basis_summary)) >= 10),
    CHECK (jsonb_typeof(factual_basis) = 'object')
);
CREATE INDEX regulatory_applicability_lookup_idx
    ON public.regulatory_applicability_profiles (
        tenant_id, jurisdiction_code, legal_entity_id, business_site_id, transaction_type, determination, effective_from, effective_to
    );

CREATE TABLE public.regulatory_change_proposals (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    proposal_code varchar(100) NOT NULL,
    proposal_type varchar(24) NOT NULL CHECK (proposal_type IN (
        'NEW_RULE','AMENDMENT','REPEAL','INTERPRETATION','SUSPENSION'
    )),
    title varchar(400) NOT NULL,
    rationale varchar(4000) NOT NULL,
    instrument_version_id uuid NOT NULL,
    clause_id uuid NOT NULL,
    applicability_profile_id uuid NOT NULL,
    rule_domain varchar(32) NOT NULL CHECK (rule_domain IN (
        'INCOME_TAX','VAT','WITHHOLDING','PENSION','CUSTOMS','FOREIGN_EXCHANGE','LABOUR','OTHER'
    )),
    rule_code varchar(100) NOT NULL,
    proposed_rule_payload jsonb NOT NULL,
    effective_from date NOT NULL,
    effective_to date,
    impact_summary varchar(4000) NOT NULL,
    test_vectors jsonb NOT NULL,
    status varchar(24) NOT NULL DEFAULT 'DRAFT' CHECK (status IN (
        'DRAFT','SUBMITTED','APPROVED','REJECTED','DEFERRED','ACTIVATED','WITHDRAWN'
    )),
    proposed_by uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    submitted_at timestamptz,
    approved_by uuid REFERENCES public.users(id) ON DELETE RESTRICT,
    approved_at timestamptz,
    professional_approval_reference varchar(180),
    statutory_rule_version_id uuid,
    created_at timestamptz NOT NULL,
    updated_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, proposal_code),
    FOREIGN KEY (tenant_id, instrument_version_id)
        REFERENCES public.regulatory_instrument_versions(tenant_id, id) ON DELETE RESTRICT,
    FOREIGN KEY (tenant_id, clause_id)
        REFERENCES public.regulatory_clauses(tenant_id, id) ON DELETE RESTRICT,
    FOREIGN KEY (tenant_id, applicability_profile_id)
        REFERENCES public.regulatory_applicability_profiles(tenant_id, id) ON DELETE RESTRICT,
    CHECK (effective_to IS NULL OR effective_to >= effective_from),
    CHECK (jsonb_typeof(proposed_rule_payload) = 'object'),
    CHECK (jsonb_typeof(test_vectors) = 'array' AND jsonb_array_length(test_vectors) > 0),
    CHECK (length(btrim(rationale)) >= 10),
    CHECK (length(btrim(impact_summary)) >= 10),
    CHECK (
        status NOT IN ('APPROVED','ACTIVATED')
        OR (
            approved_by IS NOT NULL
            AND approved_at IS NOT NULL
            AND professional_approval_reference IS NOT NULL
            AND statutory_rule_version_id IS NOT NULL
        )
    )
);
CREATE INDEX regulatory_change_proposals_status_idx
    ON public.regulatory_change_proposals (tenant_id, status, effective_from, created_at DESC);

CREATE TABLE public.regulatory_proposal_impacts (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    proposal_id uuid NOT NULL,
    bounded_context varchar(80) NOT NULL,
    transaction_type varchar(100),
    impacted_operation varchar(120),
    risk_level varchar(16) NOT NULL CHECK (risk_level IN ('LOW','MEDIUM','HIGH','CRITICAL')),
    impact_description varchar(2000) NOT NULL,
    created_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, proposal_id, bounded_context, transaction_type, impacted_operation),
    FOREIGN KEY (tenant_id, proposal_id)
        REFERENCES public.regulatory_change_proposals(tenant_id, id) ON DELETE RESTRICT,
    CHECK (length(btrim(impact_description)) >= 10)
);
CREATE INDEX regulatory_proposal_impacts_context_idx
    ON public.regulatory_proposal_impacts (tenant_id, bounded_context, transaction_type);

CREATE TABLE public.regulatory_review_decisions (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    proposal_id uuid NOT NULL,
    reviewer_id uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    decision varchar(24) NOT NULL CHECK (decision IN ('ACCEPT','REJECT','REQUEST_CHANGES','DEFER')),
    qualification_code varchar(80) NOT NULL,
    qualification_reference varchar(180) NOT NULL,
    source_text_verified boolean NOT NULL DEFAULT false,
    applicability_verified boolean NOT NULL DEFAULT false,
    impact_mapping_reviewed boolean NOT NULL DEFAULT false,
    test_vectors_reviewed boolean NOT NULL DEFAULT false,
    decision_reason varchar(3000) NOT NULL,
    decided_at timestamptz NOT NULL,
    created_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    FOREIGN KEY (tenant_id, proposal_id)
        REFERENCES public.regulatory_change_proposals(tenant_id, id) ON DELETE RESTRICT,
    CHECK (length(btrim(qualification_reference)) >= 5),
    CHECK (length(btrim(decision_reason)) >= 10),
    CHECK (
        decision <> 'ACCEPT'
        OR (
            source_text_verified
            AND applicability_verified
            AND impact_mapping_reviewed
            AND test_vectors_reviewed
        )
    )
);
CREATE INDEX regulatory_review_decisions_proposal_idx
    ON public.regulatory_review_decisions (tenant_id, proposal_id, decided_at DESC);

CREATE TABLE public.regulatory_rule_activation_events (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    proposal_id uuid NOT NULL,
    statutory_rule_version_id uuid NOT NULL,
    proposer_id uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    professional_reviewer_id uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    compliance_approver_id uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    activated_by uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    activation_reason varchar(3000) NOT NULL,
    activation_sha256 char(64) NOT NULL CHECK (activation_sha256 ~ '^[0-9a-f]{64}$'),
    activated_at timestamptz NOT NULL,
    effective_from date NOT NULL,
    effective_to date,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, statutory_rule_version_id),
    FOREIGN KEY (tenant_id, proposal_id)
        REFERENCES public.regulatory_change_proposals(tenant_id, id) ON DELETE RESTRICT,
    FOREIGN KEY (tenant_id, statutory_rule_version_id)
        REFERENCES public.statutory_rule_versions(tenant_id, id) ON DELETE RESTRICT,
    CHECK (proposer_id <> professional_reviewer_id),
    CHECK (proposer_id <> compliance_approver_id),
    CHECK (proposer_id <> activated_by),
    CHECK (professional_reviewer_id <> compliance_approver_id),
    CHECK (professional_reviewer_id <> activated_by),
    CHECK (compliance_approver_id <> activated_by),
    CHECK (effective_to IS NULL OR effective_to >= effective_from),
    CHECK (length(btrim(activation_reason)) >= 10)
);
CREATE INDEX regulatory_rule_activation_effective_idx
    ON public.regulatory_rule_activation_events (tenant_id, effective_from, effective_to, activated_at);

CREATE TABLE public.regulatory_obligations (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    obligation_code varchar(100) NOT NULL,
    title varchar(400) NOT NULL,
    description varchar(3000) NOT NULL,
    authority_id uuid NOT NULL,
    instrument_version_id uuid NOT NULL,
    clause_id uuid NOT NULL,
    applicability_profile_id uuid NOT NULL,
    responsible_role_code varchar(80) NOT NULL,
    responsible_user_id uuid REFERENCES public.users(id) ON DELETE RESTRICT,
    frequency_code varchar(24) NOT NULL CHECK (frequency_code IN (
        'ONE_TIME','DAILY','WEEKLY','MONTHLY','QUARTERLY','ANNUAL','EVENT_BASED'
    )),
    due_rule jsonb NOT NULL,
    effective_from date NOT NULL,
    effective_to date,
    status varchar(16) NOT NULL DEFAULT 'ACTIVE' CHECK (status IN ('ACTIVE','SUSPENDED','COMPLETED','SUPERSEDED')),
    created_by uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    created_at timestamptz NOT NULL,
    updated_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, obligation_code),
    FOREIGN KEY (tenant_id, authority_id)
        REFERENCES public.regulatory_authorities(tenant_id, id) ON DELETE RESTRICT,
    FOREIGN KEY (tenant_id, instrument_version_id)
        REFERENCES public.regulatory_instrument_versions(tenant_id, id) ON DELETE RESTRICT,
    FOREIGN KEY (tenant_id, clause_id)
        REFERENCES public.regulatory_clauses(tenant_id, id) ON DELETE RESTRICT,
    FOREIGN KEY (tenant_id, applicability_profile_id)
        REFERENCES public.regulatory_applicability_profiles(tenant_id, id) ON DELETE RESTRICT,
    CHECK (effective_to IS NULL OR effective_to >= effective_from),
    CHECK (jsonb_typeof(due_rule) = 'object'),
    CHECK (length(btrim(description)) >= 10)
);
CREATE INDEX regulatory_obligations_due_idx
    ON public.regulatory_obligations (tenant_id, status, effective_from, responsible_role_code);

CREATE TABLE public.regulatory_obligation_occurrences (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    obligation_id uuid NOT NULL,
    period_key varchar(80) NOT NULL,
    due_date date NOT NULL,
    status varchar(20) NOT NULL DEFAULT 'OPEN' CHECK (status IN ('OPEN','SUBMITTED','COMPLETED','OVERDUE','WAIVED')),
    completed_at timestamptz,
    evidence_document_reference uuid,
    submission_reference varchar(180),
    waiver_reason varchar(2000),
    recorded_by uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    created_at timestamptz NOT NULL,
    updated_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, obligation_id, period_key),
    FOREIGN KEY (tenant_id, obligation_id)
        REFERENCES public.regulatory_obligations(tenant_id, id) ON DELETE RESTRICT,
    FOREIGN KEY (tenant_id, evidence_document_reference)
        REFERENCES public.document_assets(tenant_id, id) ON DELETE RESTRICT,
    CHECK (
        (status IN ('OPEN','OVERDUE') AND completed_at IS NULL AND submission_reference IS NULL AND waiver_reason IS NULL)
        OR (status IN ('SUBMITTED','COMPLETED') AND completed_at IS NOT NULL AND submission_reference IS NOT NULL AND waiver_reason IS NULL)
        OR (status = 'WAIVED' AND completed_at IS NOT NULL AND waiver_reason IS NOT NULL AND length(btrim(waiver_reason)) >= 10)
    )
);
CREATE INDEX regulatory_obligation_occurrences_due_idx
    ON public.regulatory_obligation_occurrences (tenant_id, due_date, status);

CREATE TABLE public.regulatory_transaction_rule_snapshots (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    transaction_domain varchar(40) NOT NULL,
    transaction_type varchar(100) NOT NULL,
    transaction_id uuid NOT NULL,
    transaction_date date NOT NULL,
    period_start date,
    period_end date,
    statutory_rule_version_id uuid NOT NULL,
    instrument_version_id uuid NOT NULL,
    clause_id uuid NOT NULL,
    applicability_profile_id uuid NOT NULL,
    snapshot_status varchar(32) NOT NULL CHECK (snapshot_status IN (
        'DRAFT_CALCULATION','APPROVED_FOR_POSTING','POSTED','REVERSED'
    )),
    input_snapshot jsonb NOT NULL,
    result_snapshot jsonb NOT NULL,
    input_sha256 char(64) NOT NULL CHECK (input_sha256 ~ '^[0-9a-f]{64}$'),
    result_sha256 char(64) NOT NULL CHECK (result_sha256 ~ '^[0-9a-f]{64}$'),
    captured_by uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    captured_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, transaction_type, transaction_id, statutory_rule_version_id),
    FOREIGN KEY (tenant_id, statutory_rule_version_id)
        REFERENCES public.statutory_rule_versions(tenant_id, id) ON DELETE RESTRICT,
    FOREIGN KEY (tenant_id, instrument_version_id)
        REFERENCES public.regulatory_instrument_versions(tenant_id, id) ON DELETE RESTRICT,
    FOREIGN KEY (tenant_id, clause_id)
        REFERENCES public.regulatory_clauses(tenant_id, id) ON DELETE RESTRICT,
    FOREIGN KEY (tenant_id, applicability_profile_id)
        REFERENCES public.regulatory_applicability_profiles(tenant_id, id) ON DELETE RESTRICT,
    CHECK (period_end IS NULL OR period_start IS NULL OR period_end >= period_start),
    CHECK (jsonb_typeof(input_snapshot) = 'object'),
    CHECK (jsonb_typeof(result_snapshot) = 'object')
);
CREATE INDEX regulatory_transaction_snapshots_lookup_idx
    ON public.regulatory_transaction_rule_snapshots (tenant_id, transaction_domain, transaction_type, transaction_id, transaction_date);

ALTER TABLE public.statutory_rule_versions
    ADD COLUMN instrument_version_id uuid,
    ADD COLUMN clause_id uuid,
    ADD COLUMN applicability_profile_id uuid,
    ADD COLUMN change_proposal_id uuid,
    ADD COLUMN activation_status varchar(28) NOT NULL DEFAULT 'INACTIVE'
        CHECK (activation_status IN ('INACTIVE','APPROVED_FOR_ACTIVATION','ACTIVE','SUSPENDED','SUPERSEDED')),
    ADD COLUMN activation_sha256 char(64),
    ADD CONSTRAINT statutory_rule_versions_instrument_fk
        FOREIGN KEY (tenant_id, instrument_version_id)
        REFERENCES public.regulatory_instrument_versions(tenant_id, id) ON DELETE RESTRICT,
    ADD CONSTRAINT statutory_rule_versions_clause_fk
        FOREIGN KEY (tenant_id, clause_id)
        REFERENCES public.regulatory_clauses(tenant_id, id) ON DELETE RESTRICT,
    ADD CONSTRAINT statutory_rule_versions_applicability_fk
        FOREIGN KEY (tenant_id, applicability_profile_id)
        REFERENCES public.regulatory_applicability_profiles(tenant_id, id) ON DELETE RESTRICT,
    ADD CONSTRAINT statutory_rule_versions_proposal_fk
        FOREIGN KEY (tenant_id, change_proposal_id)
        REFERENCES public.regulatory_change_proposals(tenant_id, id) ON DELETE RESTRICT,
    ADD CONSTRAINT statutory_rule_versions_activation_evidence_check CHECK (
        activation_status NOT IN ('APPROVED_FOR_ACTIVATION','ACTIVE','SUSPENDED','SUPERSEDED')
        OR (
            instrument_version_id IS NOT NULL
            AND clause_id IS NOT NULL
            AND applicability_profile_id IS NOT NULL
            AND change_proposal_id IS NOT NULL
        )
    ),
    ADD CONSTRAINT statutory_rule_versions_activation_hash_check CHECK (
        activation_status NOT IN ('ACTIVE','SUSPENDED','SUPERSEDED')
        OR activation_sha256 IS NOT NULL
    );
ALTER TABLE public.regulatory_change_proposals
    ADD CONSTRAINT regulatory_change_proposals_rule_version_fk
        FOREIGN KEY (tenant_id, statutory_rule_version_id)
        REFERENCES public.statutory_rule_versions(tenant_id, id) ON DELETE RESTRICT;

CREATE OR REPLACE FUNCTION public.prevent_regulatory_evidence_mutation() RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    RAISE EXCEPTION '% is immutable evidence; create a new version or event instead.', TG_TABLE_NAME
        USING ERRCODE = '55000';
END;
$$;

CREATE TRIGGER regulatory_instrument_versions_immutable
    BEFORE UPDATE OR DELETE ON public.regulatory_instrument_versions
    FOR EACH ROW EXECUTE FUNCTION public.prevent_regulatory_evidence_mutation();
CREATE TRIGGER regulatory_source_verifications_immutable
    BEFORE UPDATE OR DELETE ON public.regulatory_source_verifications
    FOR EACH ROW EXECUTE FUNCTION public.prevent_regulatory_evidence_mutation();
CREATE TRIGGER regulatory_clauses_immutable
    BEFORE UPDATE OR DELETE ON public.regulatory_clauses
    FOR EACH ROW EXECUTE FUNCTION public.prevent_regulatory_evidence_mutation();
CREATE TRIGGER regulatory_instrument_relationships_immutable
    BEFORE UPDATE OR DELETE ON public.regulatory_instrument_relationships
    FOR EACH ROW EXECUTE FUNCTION public.prevent_regulatory_evidence_mutation();
CREATE TRIGGER regulatory_applicability_profiles_immutable
    BEFORE UPDATE OR DELETE ON public.regulatory_applicability_profiles
    FOR EACH ROW EXECUTE FUNCTION public.prevent_regulatory_evidence_mutation();
CREATE TRIGGER regulatory_proposal_impacts_immutable
    BEFORE UPDATE OR DELETE ON public.regulatory_proposal_impacts
    FOR EACH ROW EXECUTE FUNCTION public.prevent_regulatory_evidence_mutation();
CREATE TRIGGER regulatory_review_decisions_immutable
    BEFORE UPDATE OR DELETE ON public.regulatory_review_decisions
    FOR EACH ROW EXECUTE FUNCTION public.prevent_regulatory_evidence_mutation();
CREATE TRIGGER regulatory_rule_activation_events_immutable
    BEFORE UPDATE OR DELETE ON public.regulatory_rule_activation_events
    FOR EACH ROW EXECUTE FUNCTION public.prevent_regulatory_evidence_mutation();
CREATE TRIGGER regulatory_transaction_rule_snapshots_immutable
    BEFORE UPDATE OR DELETE ON public.regulatory_transaction_rule_snapshots
    FOR EACH ROW EXECUTE FUNCTION public.prevent_regulatory_evidence_mutation();

CREATE OR REPLACE FUNCTION public.guard_regulatory_proposal_transition() RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    IF TG_OP = 'DELETE' THEN
        RAISE EXCEPTION 'Regulatory proposals are audited; withdraw rather than delete.'
            USING ERRCODE = '55000';
    END IF;
    IF OLD.tenant_id IS DISTINCT FROM NEW.tenant_id
       OR OLD.proposal_code IS DISTINCT FROM NEW.proposal_code
       OR OLD.proposal_type IS DISTINCT FROM NEW.proposal_type
       OR OLD.title IS DISTINCT FROM NEW.title
       OR OLD.rationale IS DISTINCT FROM NEW.rationale
       OR OLD.instrument_version_id IS DISTINCT FROM NEW.instrument_version_id
       OR OLD.clause_id IS DISTINCT FROM NEW.clause_id
       OR OLD.applicability_profile_id IS DISTINCT FROM NEW.applicability_profile_id
       OR OLD.rule_domain IS DISTINCT FROM NEW.rule_domain
       OR OLD.rule_code IS DISTINCT FROM NEW.rule_code
       OR OLD.proposed_rule_payload IS DISTINCT FROM NEW.proposed_rule_payload
       OR OLD.effective_from IS DISTINCT FROM NEW.effective_from
       OR OLD.effective_to IS DISTINCT FROM NEW.effective_to
       OR OLD.impact_summary IS DISTINCT FROM NEW.impact_summary
       OR OLD.test_vectors IS DISTINCT FROM NEW.test_vectors
       OR OLD.proposed_by IS DISTINCT FROM NEW.proposed_by
       OR OLD.created_at IS DISTINCT FROM NEW.created_at THEN
        RAISE EXCEPTION 'Submitted regulatory proposal content is immutable; create a superseding proposal.'
            USING ERRCODE = '55000';
    END IF;
    IF NOT (
        (OLD.status = 'DRAFT' AND NEW.status IN ('SUBMITTED','WITHDRAWN'))
        OR (OLD.status = 'SUBMITTED' AND NEW.status IN ('APPROVED','REJECTED','DEFERRED'))
        OR (OLD.status = 'APPROVED' AND NEW.status = 'ACTIVATED')
    ) THEN
        RAISE EXCEPTION 'Invalid regulatory proposal state transition from % to %.', OLD.status, NEW.status
            USING ERRCODE = '55000';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER regulatory_change_proposals_transition
    BEFORE UPDATE OR DELETE ON public.regulatory_change_proposals
    FOR EACH ROW EXECUTE FUNCTION public.guard_regulatory_proposal_transition();

CREATE OR REPLACE FUNCTION public.guard_statutory_rule_activation() RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    event_row public.regulatory_rule_activation_events%ROWTYPE;
    proposal_row public.regulatory_change_proposals%ROWTYPE;
    review_row public.regulatory_review_decisions%ROWTYPE;
BEGIN
    IF TG_OP = 'INSERT' THEN
        IF NEW.activation_status <> 'INACTIVE'
           OR NEW.verification_status <> 'UNVERIFIED'
           OR NEW.verified_by IS NOT NULL
           OR NEW.verified_at IS NOT NULL
           OR NEW.professional_approval_reference IS NOT NULL THEN
            RAISE EXCEPTION 'A statutory rule must be inserted unverified and inactive; source verification, professional approval and activation are separate audited transitions.'
                USING ERRCODE = '23514';
        END IF;
        RETURN NEW;
    END IF;

    IF OLD.activation_status IN ('ACTIVE','SUSPENDED','SUPERSEDED')
       AND (
          NEW.jurisdiction_code IS DISTINCT FROM OLD.jurisdiction_code
          OR NEW.rule_domain IS DISTINCT FROM OLD.rule_domain
          OR NEW.rule_code IS DISTINCT FROM OLD.rule_code
          OR NEW.source_authority IS DISTINCT FROM OLD.source_authority
          OR NEW.source_title IS DISTINCT FROM OLD.source_title
          OR NEW.source_reference IS DISTINCT FROM OLD.source_reference
          OR NEW.source_sha256 IS DISTINCT FROM OLD.source_sha256
          OR NEW.source_document_reference IS DISTINCT FROM OLD.source_document_reference
          OR NEW.publication_date IS DISTINCT FROM OLD.publication_date
          OR NEW.effective_from IS DISTINCT FROM OLD.effective_from
          OR NEW.effective_to IS DISTINCT FROM OLD.effective_to
          OR NEW.rule_payload IS DISTINCT FROM OLD.rule_payload
          OR NEW.instrument_version_id IS DISTINCT FROM OLD.instrument_version_id
          OR NEW.clause_id IS DISTINCT FROM OLD.clause_id
          OR NEW.applicability_profile_id IS DISTINCT FROM OLD.applicability_profile_id
          OR NEW.change_proposal_id IS DISTINCT FROM OLD.change_proposal_id
          OR NEW.verification_status IS DISTINCT FROM OLD.verification_status
          OR NEW.verified_by IS DISTINCT FROM OLD.verified_by
          OR NEW.verified_at IS DISTINCT FROM OLD.verified_at
          OR NEW.professional_approval_reference IS DISTINCT FROM OLD.professional_approval_reference
          OR NEW.activation_sha256 IS DISTINCT FROM OLD.activation_sha256
       ) THEN
        RAISE EXCEPTION 'An activated statutory rule is immutable; create a new reviewed rule version.'
            USING ERRCODE = '55000';
    END IF;

    IF OLD.activation_status = 'ACTIVE' AND NEW.activation_status <> 'ACTIVE' THEN
        RAISE EXCEPTION 'Active rule suspension and supersession require a separate lifecycle-event workflow; direct status changes are prohibited.'
            USING ERRCODE = '55000';
    END IF;
    IF OLD.activation_status = 'SUSPENDED' AND NEW.activation_status <> 'SUSPENDED' THEN
        RAISE EXCEPTION 'A suspended statutory rule cannot be reactivated; create a new reviewed rule version.'
            USING ERRCODE = '55000';
    END IF;
    IF OLD.activation_status = 'SUPERSEDED' AND NEW.activation_status <> 'SUPERSEDED' THEN
        RAISE EXCEPTION 'A superseded statutory rule is terminal; create a new rule version.'
            USING ERRCODE = '55000';
    END IF;

    IF NEW.activation_status = 'ACTIVE' AND OLD.activation_status <> 'ACTIVE' THEN
        IF OLD.activation_status <> 'APPROVED_FOR_ACTIVATION' THEN
            RAISE EXCEPTION 'A statutory rule can activate only from APPROVED_FOR_ACTIVATION.'
                USING ERRCODE = '23514';
        END IF;
        IF NEW.verification_status <> 'PROFESSIONAL_APPROVED'
           OR NEW.instrument_version_id IS NULL
           OR NEW.clause_id IS NULL
           OR NEW.applicability_profile_id IS NULL
           OR NEW.change_proposal_id IS NULL
           OR NEW.activation_sha256 IS NULL THEN
            RAISE EXCEPTION 'A statutory rule cannot activate without professional approval and exact source/applicability provenance.'
                USING ERRCODE = '23514';
        END IF;

        SELECT * INTO event_row
          FROM public.regulatory_rule_activation_events e
         WHERE e.tenant_id = NEW.tenant_id
           AND e.statutory_rule_version_id = NEW.id
           AND e.activation_sha256 = NEW.activation_sha256
           AND e.proposal_id = NEW.change_proposal_id
           AND e.effective_from = NEW.effective_from
           AND e.effective_to IS NOT DISTINCT FROM NEW.effective_to;
        IF NOT FOUND THEN
            RAISE EXCEPTION 'A matching durable regulatory activation event is required before a rule can become active.'
                USING ERRCODE = '23514';
        END IF;

        SELECT * INTO proposal_row
          FROM public.regulatory_change_proposals p
         WHERE p.tenant_id = NEW.tenant_id
           AND p.id = NEW.change_proposal_id
           AND p.status = 'APPROVED'
           AND p.statutory_rule_version_id = NEW.id
           AND p.approved_by IS NOT NULL
           AND p.approved_by <> p.proposed_by;
        IF NOT FOUND
           OR event_row.proposer_id IS DISTINCT FROM proposal_row.proposed_by
           OR event_row.compliance_approver_id IS DISTINCT FROM proposal_row.approved_by
           OR event_row.activated_by IN (proposal_row.proposed_by, proposal_row.approved_by) THEN
            RAISE EXCEPTION 'Activation actors must match the approved proposal and remain separated from author and compliance approver.'
                USING ERRCODE = '23514';
        END IF;

        SELECT * INTO review_row
          FROM public.regulatory_review_decisions d
         WHERE d.tenant_id = NEW.tenant_id
           AND d.proposal_id = NEW.change_proposal_id
         ORDER BY d.decided_at DESC, d.id DESC
         LIMIT 1;
        IF NOT FOUND
           OR review_row.decision <> 'ACCEPT'
           OR NOT review_row.source_text_verified
           OR NOT review_row.applicability_verified
           OR NOT review_row.impact_mapping_reviewed
           OR NOT review_row.test_vectors_reviewed
           OR review_row.reviewer_id IS DISTINCT FROM event_row.professional_reviewer_id
           OR review_row.reviewer_id IN (proposal_row.proposed_by, proposal_row.approved_by, event_row.activated_by) THEN
            RAISE EXCEPTION 'Activation requires the latest ACCEPT review and four distinct proposal, reviewer, approver and activator identities.'
                USING ERRCODE = '23514';
        END IF;

        IF NOT EXISTS (
            SELECT 1
              FROM public.regulatory_source_verifications v
             WHERE v.tenant_id = NEW.tenant_id
               AND v.instrument_version_id = NEW.instrument_version_id
               AND v.decision = 'VERIFIED'
               AND v.official_source_confirmed
               AND v.checksum_confirmed
               AND v.metadata_complete
               AND NOT EXISTS (
                   SELECT 1
                     FROM public.regulatory_source_verifications newer
                    WHERE newer.tenant_id = v.tenant_id
                      AND newer.instrument_version_id = v.instrument_version_id
                      AND newer.verification_sequence > v.verification_sequence
               )
        ) THEN
            RAISE EXCEPTION 'The latest official source verification must remain VERIFIED at activation time.'
                USING ERRCODE = '23514';
        END IF;

        IF NOT EXISTS (
            SELECT 1
              FROM public.regulatory_applicability_profiles a
             WHERE a.tenant_id = NEW.tenant_id
               AND a.id = NEW.applicability_profile_id
               AND a.instrument_version_id = NEW.instrument_version_id
               AND a.clause_id = NEW.clause_id
               AND a.determination = 'APPLIES'
               AND a.effective_from <= NEW.effective_from
               AND (
                   (NEW.effective_to IS NOT NULL AND (a.effective_to IS NULL OR a.effective_to >= NEW.effective_to))
                   OR (NEW.effective_to IS NULL AND a.effective_to IS NULL)
               )
        ) THEN
            RAISE EXCEPTION 'A matching APPLIES applicability profile covering the exact rule period is required.'
                USING ERRCODE = '23514';
        END IF;

        IF (
            SELECT COUNT(DISTINCT actor_id)
              FROM unnest(ARRAY[
                  (SELECT v.recorded_by
                     FROM public.regulatory_instrument_versions v
                    WHERE v.tenant_id = NEW.tenant_id
                      AND v.id = NEW.instrument_version_id),
                  (SELECT v.verified_by
                     FROM public.regulatory_source_verifications v
                    WHERE v.tenant_id = NEW.tenant_id
                      AND v.instrument_version_id = NEW.instrument_version_id
                    ORDER BY v.verification_sequence DESC
                    LIMIT 1),
                  (SELECT c.recorded_by
                     FROM public.regulatory_clauses c
                    WHERE c.tenant_id = NEW.tenant_id
                      AND c.id = NEW.clause_id),
                  (SELECT a.reviewed_by
                     FROM public.regulatory_applicability_profiles a
                    WHERE a.tenant_id = NEW.tenant_id
                      AND a.id = NEW.applicability_profile_id),
                  proposal_row.proposed_by,
                  review_row.reviewer_id,
                  proposal_row.approved_by,
                  event_row.activated_by
              ]::uuid[]) AS actors(actor_id)
             WHERE actor_id IS NOT NULL
        ) <> 8 THEN
            RAISE EXCEPTION 'Source capture, source verification, clause transcription, applicability assessment, proposal authorship, professional review, compliance approval and statutory activation require eight distinct actors.'
                USING ERRCODE = '23514';
        END IF;

        IF EXISTS (
            SELECT 1
              FROM public.statutory_rule_versions existing
             WHERE existing.tenant_id = NEW.tenant_id
               AND existing.id <> NEW.id
               AND existing.jurisdiction_code = NEW.jurisdiction_code
               AND existing.rule_domain = NEW.rule_domain
               AND existing.rule_code = NEW.rule_code
               AND existing.activation_status = 'ACTIVE'
               AND existing.effective_from <= COALESCE(NEW.effective_to, DATE '9999-12-31')
               AND (existing.effective_to IS NULL OR existing.effective_to >= NEW.effective_from)
        ) THEN
            RAISE EXCEPTION 'An overlapping active statutory rule version already exists for this jurisdiction, domain and rule code; formally supersede it before activation.'
                USING ERRCODE = '23514';
        END IF;
    END IF;

    RETURN NEW;
END;
$$;

CREATE TRIGGER statutory_rule_activation_guard
    BEFORE INSERT OR UPDATE ON public.statutory_rule_versions
    FOR EACH ROW EXECUTE FUNCTION public.guard_statutory_rule_activation();

CREATE OR REPLACE FUNCTION public.guard_regulatory_obligation_occurrence_transition() RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    IF TG_OP = 'DELETE' THEN
        RAISE EXCEPTION 'Regulatory obligation occurrences are audited; do not delete them.'
            USING ERRCODE = '55000';
    END IF;

    IF TG_OP = 'UPDATE' THEN
        IF OLD.tenant_id IS DISTINCT FROM NEW.tenant_id
           OR OLD.obligation_id IS DISTINCT FROM NEW.obligation_id
           OR OLD.period_key IS DISTINCT FROM NEW.period_key
           OR OLD.due_date IS DISTINCT FROM NEW.due_date
           OR OLD.recorded_by IS DISTINCT FROM NEW.recorded_by
           OR OLD.created_at IS DISTINCT FROM NEW.created_at THEN
            RAISE EXCEPTION 'Regulatory occurrence identity and period are immutable.'
                USING ERRCODE = '55000';
        END IF;
        IF OLD.status NOT IN ('OPEN','OVERDUE') THEN
            RAISE EXCEPTION 'A terminal regulatory occurrence cannot be changed.'
                USING ERRCODE = '55000';
        END IF;
        IF OLD.status = 'OPEN' AND NEW.status NOT IN ('OPEN','OVERDUE','SUBMITTED','COMPLETED','WAIVED') THEN
            RAISE EXCEPTION 'Invalid regulatory occurrence transition from OPEN to %.', NEW.status
                USING ERRCODE = '23514';
        END IF;
        IF OLD.status = 'OVERDUE' AND NEW.status NOT IN ('OVERDUE','SUBMITTED','COMPLETED','WAIVED') THEN
            RAISE EXCEPTION 'Invalid regulatory occurrence transition from OVERDUE to %.', NEW.status
                USING ERRCODE = '23514';
        END IF;
    END IF;

    IF NEW.status IN ('OPEN','OVERDUE') THEN
        IF NEW.completed_at IS NOT NULL
           OR NEW.evidence_document_reference IS NOT NULL
           OR NEW.submission_reference IS NOT NULL
           OR NEW.waiver_reason IS NOT NULL THEN
            RAISE EXCEPTION 'An open or overdue occurrence cannot carry completion, submission or waiver evidence.'
                USING ERRCODE = '23514';
        END IF;
    ELSIF NEW.status IN ('SUBMITTED','COMPLETED') THEN
        IF NEW.completed_at IS NULL
           OR NEW.evidence_document_reference IS NULL
           OR NEW.submission_reference IS NULL THEN
            RAISE EXCEPTION 'A submitted or completed occurrence requires stored evidence, submission reference and completion timestamp.'
                USING ERRCODE = '23514';
        END IF;
        IF NEW.waiver_reason IS NOT NULL THEN
            RAISE EXCEPTION 'A submitted or completed occurrence cannot carry a waiver reason.'
                USING ERRCODE = '23514';
        END IF;
    ELSIF NEW.status = 'WAIVED' THEN
        IF NEW.completed_at IS NULL
           OR NEW.waiver_reason IS NULL
           OR length(btrim(NEW.waiver_reason)) < 10 THEN
            RAISE EXCEPTION 'A waived occurrence requires a timestamp and documented waiver reason.'
                USING ERRCODE = '23514';
        END IF;
    ELSE
        RAISE EXCEPTION 'Unsupported regulatory occurrence state %.', NEW.status
            USING ERRCODE = '23514';
    END IF;

    RETURN NEW;
END;
$$;
CREATE TRIGGER regulatory_obligation_occurrences_transition
    BEFORE INSERT OR UPDATE OR DELETE ON public.regulatory_obligation_occurrences
    FOR EACH ROW EXECUTE FUNCTION public.guard_regulatory_obligation_occurrence_transition();

DO $$
DECLARE t text;
BEGIN
    FOREACH t IN ARRAY ARRAY[
        'regulatory_authorities','regulatory_instruments','regulatory_instrument_versions',
        'regulatory_source_verifications','regulatory_clauses','regulatory_instrument_relationships',
        'regulatory_applicability_profiles','regulatory_change_proposals','regulatory_proposal_impacts',
        'regulatory_review_decisions','regulatory_rule_activation_events','regulatory_obligations',
        'regulatory_obligation_occurrences','regulatory_transaction_rule_snapshots'
    ] LOOP
        EXECUTE format('ALTER TABLE public.%I ENABLE ROW LEVEL SECURITY', t);
        EXECUTE format('ALTER TABLE public.%I FORCE ROW LEVEL SECURITY', t);
        EXECUTE format(
            'CREATE POLICY tenant_isolation ON public.%I USING (tenant_id = NULLIF(current_setting(''app.current_tenant_id'', true), '''')::uuid) WITH CHECK (tenant_id = NULLIF(current_setting(''app.current_tenant_id'', true), '''')::uuid)',
            t
        );
        EXECUTE format('REVOKE ALL ON TABLE public.%I FROM PUBLIC, app_runtime', t);
    END LOOP;
END $$;

REVOKE ALL ON TABLE public.statutory_rule_versions FROM PUBLIC, app_runtime;
GRANT SELECT, INSERT ON TABLE public.regulatory_authorities TO app_runtime;
GRANT UPDATE (status, updated_at) ON TABLE public.regulatory_authorities TO app_runtime;
GRANT SELECT, INSERT ON TABLE public.regulatory_instruments TO app_runtime;
GRANT UPDATE (status, updated_at) ON TABLE public.regulatory_instruments TO app_runtime;
GRANT SELECT, INSERT ON TABLE public.regulatory_instrument_versions,
    public.regulatory_source_verifications, public.regulatory_clauses,
    public.regulatory_instrument_relationships, public.regulatory_applicability_profiles,
    public.regulatory_proposal_impacts, public.regulatory_review_decisions,
    public.regulatory_rule_activation_events, public.regulatory_transaction_rule_snapshots TO app_runtime;
GRANT SELECT, INSERT ON TABLE public.regulatory_change_proposals TO app_runtime;
GRANT UPDATE (status, submitted_at, approved_by, approved_at, professional_approval_reference, statutory_rule_version_id, updated_at)
    ON TABLE public.regulatory_change_proposals TO app_runtime;
GRANT SELECT, INSERT ON TABLE public.regulatory_obligations TO app_runtime;
GRANT UPDATE (status, updated_at) ON TABLE public.regulatory_obligations TO app_runtime;
GRANT SELECT, INSERT ON TABLE public.regulatory_obligation_occurrences TO app_runtime;
GRANT UPDATE (status, completed_at, evidence_document_reference, submission_reference, waiver_reason, updated_at)
    ON TABLE public.regulatory_obligation_occurrences TO app_runtime;
GRANT SELECT, INSERT ON TABLE public.statutory_rule_versions TO app_runtime;
GRANT UPDATE (verification_status, verified_by, verified_at, professional_approval_reference, activation_status, activation_sha256, updated_at)
    ON TABLE public.statutory_rule_versions TO app_runtime;
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP TRIGGER IF EXISTS statutory_rule_activation_guard ON public.statutory_rule_versions;
DROP TRIGGER IF EXISTS regulatory_change_proposals_transition ON public.regulatory_change_proposals;
DROP TRIGGER IF EXISTS regulatory_obligation_occurrences_transition ON public.regulatory_obligation_occurrences;
DROP TRIGGER IF EXISTS regulatory_instrument_versions_immutable ON public.regulatory_instrument_versions;
DROP TRIGGER IF EXISTS regulatory_source_verifications_immutable ON public.regulatory_source_verifications;
DROP TRIGGER IF EXISTS regulatory_clauses_immutable ON public.regulatory_clauses;
DROP TRIGGER IF EXISTS regulatory_instrument_relationships_immutable ON public.regulatory_instrument_relationships;
DROP TRIGGER IF EXISTS regulatory_applicability_profiles_immutable ON public.regulatory_applicability_profiles;
DROP TRIGGER IF EXISTS regulatory_proposal_impacts_immutable ON public.regulatory_proposal_impacts;
DROP TRIGGER IF EXISTS regulatory_review_decisions_immutable ON public.regulatory_review_decisions;
DROP TRIGGER IF EXISTS regulatory_rule_activation_events_immutable ON public.regulatory_rule_activation_events;
DROP TRIGGER IF EXISTS regulatory_transaction_rule_snapshots_immutable ON public.regulatory_transaction_rule_snapshots;
DROP FUNCTION IF EXISTS public.guard_statutory_rule_activation();
DROP FUNCTION IF EXISTS public.guard_regulatory_proposal_transition();
DROP FUNCTION IF EXISTS public.guard_regulatory_obligation_occurrence_transition();
DROP FUNCTION IF EXISTS public.prevent_regulatory_evidence_mutation();

ALTER TABLE public.regulatory_change_proposals
    DROP CONSTRAINT IF EXISTS regulatory_change_proposals_rule_version_fk;
ALTER TABLE public.statutory_rule_versions
    DROP CONSTRAINT IF EXISTS statutory_rule_versions_activation_hash_check,
    DROP CONSTRAINT IF EXISTS statutory_rule_versions_activation_evidence_check,
    DROP CONSTRAINT IF EXISTS statutory_rule_versions_proposal_fk,
    DROP CONSTRAINT IF EXISTS statutory_rule_versions_applicability_fk,
    DROP CONSTRAINT IF EXISTS statutory_rule_versions_clause_fk,
    DROP CONSTRAINT IF EXISTS statutory_rule_versions_instrument_fk,
    DROP COLUMN IF EXISTS activation_sha256,
    DROP COLUMN IF EXISTS activation_status,
    DROP COLUMN IF EXISTS change_proposal_id,
    DROP COLUMN IF EXISTS applicability_profile_id,
    DROP COLUMN IF EXISTS clause_id,
    DROP COLUMN IF EXISTS instrument_version_id;

DROP TABLE IF EXISTS public.regulatory_transaction_rule_snapshots CASCADE;
DROP TABLE IF EXISTS public.regulatory_obligation_occurrences CASCADE;
DROP TABLE IF EXISTS public.regulatory_obligations CASCADE;
DROP TABLE IF EXISTS public.regulatory_rule_activation_events CASCADE;
DROP TABLE IF EXISTS public.regulatory_review_decisions CASCADE;
DROP TABLE IF EXISTS public.regulatory_proposal_impacts CASCADE;
DROP TABLE IF EXISTS public.regulatory_change_proposals CASCADE;
DROP TABLE IF EXISTS public.regulatory_applicability_profiles CASCADE;
DROP TABLE IF EXISTS public.regulatory_instrument_relationships CASCADE;
DROP TABLE IF EXISTS public.regulatory_clauses CASCADE;
DROP TABLE IF EXISTS public.regulatory_source_verifications CASCADE;
DROP TABLE IF EXISTS public.regulatory_instrument_versions CASCADE;
DROP TABLE IF EXISTS public.regulatory_instruments CASCADE;
DROP TABLE IF EXISTS public.regulatory_authorities CASCADE;

ALTER TABLE public.tenant_domain_role_assignments
    DROP CONSTRAINT IF EXISTS tenant_domain_role_assignments_role_code_check;
ALTER TABLE public.tenant_domain_role_assignments
    ADD CONSTRAINT tenant_domain_role_assignments_role_code_check CHECK (role_code IN (
        'PROCUREMENT_MANAGER','SOURCING_MANAGER','SUPPLIER_QUALITY_MANAGER','PROCUREMENT_OFFICER','PROCUREMENT_APPROVER',
        'WAREHOUSE_MANAGER','WAREHOUSE_RECEIVER','INVENTORY_MANAGER','MATERIAL_CONTROLLER','INVENTORY_OPERATOR',
        'QUALITY_INSPECTOR','QUALITY_MANAGER','QUALITY_HEAD','PROCESS_IMPROVEMENT_MANAGER','ASSIGNED_ACTION_OWNER',
        'INDUSTRIAL_ENGINEER','IE_MANAGER','PRODUCT_ENGINEERING_MANAGER','FACTORY_MANAGER',
        'PRODUCTION_PLANNER','PRODUCTION_MANAGER','PRODUCTION_SUPERVISOR','LINE_SUPERVISOR','FACTORY_OPERATOR',
        'MAINTENANCE_MANAGER','SKILLS_ASSESSOR','TRAINING_MANAGER','HR_MANAGER',
        'SALES_MANAGER','WHOLESALE_MANAGER','RETAIL_MANAGER','STORE_MANAGER','CREDIT_CONTROLLER',
        'CREDIT_MANAGER','FINANCE_MANAGER','FINANCE_DIRECTOR','FINANCIAL_CONTROLLER','CHIEF_ACCOUNTANT','ACCOUNTANT',
        'PAYROLL_MANAGER','HR_DIRECTOR','LEGAL_COUNSEL','DOCUMENT_CONTROLLER','DEPARTMENT_MANAGER',
        'BUSINESS_USER','DOMAIN_APPROVER','DOMAIN_MANAGER','PROCESS_OWNER','ORDER_FULFILMENT_MANAGER',
        'DISTRIBUTION_MANAGER','LOGISTICS_MANAGER','STORE_OPERATOR'
    ));
SQL);
    }
};

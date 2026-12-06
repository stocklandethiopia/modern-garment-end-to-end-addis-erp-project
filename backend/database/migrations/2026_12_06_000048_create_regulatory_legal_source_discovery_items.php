<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Ethiopia legal-source discovery requires PostgreSQL 18 and forced Row-Level Security.');
        }

        DB::unprepared(<<<'SQL'
CREATE TABLE public.regulatory_legal_source_discovery_items (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    catalogue_id varchar(100) NOT NULL,
    catalogue_version varchar(32) NOT NULL,
    catalogue_sha256 char(64) NOT NULL CHECK (catalogue_sha256 ~ '^[0-9a-f]{64}$'),
    source_register_git_blob_sha1 char(40) NOT NULL CHECK (source_register_git_blob_sha1 ~ '^[0-9a-f]{40}$'),
    source_code varchar(80) NOT NULL,
    source_title varchar(500) NOT NULL,
    source_aliases jsonb NOT NULL DEFAULT '[]'::jsonb,
    source_url varchar(2000) NOT NULL,
    source_host varchar(253) NOT NULL,
    source_host_directory_authority_code varchar(80),
    source_kind varchar(40) NOT NULL CHECK (source_kind IN (
        'OFFICIAL_SOURCE_FILE_LINK','OFFICIAL_SOURCE_INDEX','OFFICIAL_CATALOGUE_RECORD'
    )),
    instrument_type varchar(32) NOT NULL CHECK (instrument_type IN (
        'PROCLAMATION','REGULATION','DIRECTIVE','STANDARD','OTHER_OR_INDEX'
    )),
    related_identifiers jsonb NOT NULL DEFAULT '[]'::jsonb,
    register_sections jsonb NOT NULL DEFAULT '[]'::jsonb,
    sector_codes jsonb NOT NULL DEFAULT '[]'::jsonb,
    discovery_status varchar(20) NOT NULL DEFAULT 'DISCOVERED' CHECK (discovery_status = 'DISCOVERED'),
    source_capture_status varchar(20) NOT NULL DEFAULT 'NOT_CAPTURED' CHECK (source_capture_status = 'NOT_CAPTURED'),
    source_integrity_status varchar(20) NOT NULL DEFAULT 'NOT_VERIFIED' CHECK (source_integrity_status = 'NOT_VERIFIED'),
    official_source_verification_status varchar(24) NOT NULL DEFAULT 'NOT_VERIFIED' CHECK (official_source_verification_status = 'NOT_VERIFIED'),
    legal_applicability_status varchar(24) NOT NULL DEFAULT 'NOT_DETERMINED' CHECK (legal_applicability_status = 'NOT_DETERMINED'),
    statutory_activation_status varchar(16) NOT NULL DEFAULT 'NOT_ACTIVE' CHECK (statutory_activation_status = 'NOT_ACTIVE'),
    rule_payload_seeded boolean NOT NULL DEFAULT false CHECK (rule_payload_seeded = false),
    statutory_rule_created boolean NOT NULL DEFAULT false CHECK (statutory_rule_created = false),
    statutory_activation boolean NOT NULL DEFAULT false CHECK (statutory_activation = false),
    imported_by uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    import_reason varchar(1000) NOT NULL CHECK (length(btrim(import_reason)) >= 10),
    imported_at timestamptz NOT NULL,
    created_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, catalogue_id, catalogue_version, source_code),
    CHECK (source_url ~ '^https://'),
    CHECK (jsonb_typeof(source_aliases) = 'array'),
    CHECK (jsonb_typeof(related_identifiers) = 'array'),
    CHECK (jsonb_typeof(register_sections) = 'array'),
    CHECK (jsonb_typeof(sector_codes) = 'array')
);
CREATE INDEX regulatory_legal_source_discovery_code_idx
    ON public.regulatory_legal_source_discovery_items (tenant_id, source_code);
CREATE INDEX regulatory_legal_source_discovery_host_idx
    ON public.regulatory_legal_source_discovery_items (tenant_id, source_host);

ALTER TABLE public.regulatory_legal_source_discovery_items
    ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.regulatory_legal_source_discovery_items
    FORCE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation
    ON public.regulatory_legal_source_discovery_items
    USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
    WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid);
REVOKE ALL ON TABLE public.regulatory_legal_source_discovery_items FROM PUBLIC, app_runtime;
GRANT SELECT, INSERT ON TABLE public.regulatory_legal_source_discovery_items TO app_runtime;

CREATE TRIGGER regulatory_legal_source_discovery_immutable
    BEFORE UPDATE OR DELETE ON public.regulatory_legal_source_discovery_items
    FOR EACH ROW EXECUTE FUNCTION public.prevent_regulatory_evidence_mutation();
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP TRIGGER IF EXISTS regulatory_legal_source_discovery_immutable
    ON public.regulatory_legal_source_discovery_items;
DROP TABLE IF EXISTS public.regulatory_legal_source_discovery_items CASCADE;
SQL);
    }
};

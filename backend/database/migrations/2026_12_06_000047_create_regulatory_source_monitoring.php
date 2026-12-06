<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Regulatory source monitoring requires PostgreSQL 18 and forced Row-Level Security.');
        }

        DB::unprepared(<<<'SQL'
CREATE TABLE public.regulatory_source_monitors (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    instrument_version_id uuid NOT NULL,
    monitor_status varchar(20) NOT NULL CHECK (monitor_status IN ('ACTIVE','PAUSED','REVIEW_REQUIRED')),
    interval_hours smallint NOT NULL CHECK (interval_hours BETWEEN 1 AND 720),
    next_check_at timestamptz,
    last_checked_at timestamptz,
    last_response_etag varchar(1000),
    last_response_last_modified varchar(240),
    last_response_sha256 char(64) CHECK (last_response_sha256 IS NULL OR last_response_sha256 ~ '^[0-9a-f]{64}$'),
    last_observation_outcome varchar(24) CHECK (last_observation_outcome IS NULL OR last_observation_outcome IN (
        'BASELINED','UNCHANGED','CHANGED','NOT_MODIFIED','UNAVAILABLE','ERROR'
    )),
    change_detected_at timestamptz,
    consecutive_failures integer NOT NULL DEFAULT 0 CHECK (consecutive_failures >= 0),
    last_observation_sequence bigint NOT NULL DEFAULT 0 CHECK (last_observation_sequence >= 0),
    created_by uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    created_at timestamptz NOT NULL,
    updated_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, instrument_version_id),
    FOREIGN KEY (tenant_id, instrument_version_id)
        REFERENCES public.regulatory_instrument_versions(tenant_id, id) ON DELETE RESTRICT,
    CHECK (
        (monitor_status = 'REVIEW_REQUIRED' AND change_detected_at IS NOT NULL AND next_check_at IS NULL)
        OR
        (monitor_status <> 'REVIEW_REQUIRED' AND change_detected_at IS NULL)
    )
);
CREATE INDEX regulatory_source_monitors_due_idx
    ON public.regulatory_source_monitors (monitor_status, next_check_at)
    WHERE monitor_status = 'ACTIVE';

CREATE TABLE public.regulatory_source_monitor_observations (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    monitor_id uuid NOT NULL,
    observation_sequence bigint NOT NULL CHECK (observation_sequence > 0),
    checked_at timestamptz NOT NULL,
    outcome varchar(24) NOT NULL CHECK (outcome IN (
        'BASELINED','UNCHANGED','CHANGED','NOT_MODIFIED','UNAVAILABLE','ERROR'
    )),
    http_status smallint,
    response_etag varchar(1000),
    response_last_modified varchar(240),
    response_sha256 char(64) CHECK (response_sha256 IS NULL OR response_sha256 ~ '^[0-9a-f]{64}$'),
    response_bytes bigint NOT NULL DEFAULT 0 CHECK (response_bytes >= 0),
    error_code varchar(80),
    error_summary varchar(500),
    created_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, monitor_id, observation_sequence),
    FOREIGN KEY (tenant_id, monitor_id)
        REFERENCES public.regulatory_source_monitors(tenant_id, id) ON DELETE RESTRICT,
    CHECK (
        (outcome IN ('UNAVAILABLE','ERROR') AND error_code IS NOT NULL AND error_summary IS NOT NULL)
        OR
        (outcome NOT IN ('UNAVAILABLE','ERROR') AND error_code IS NULL AND error_summary IS NULL)
    )
);
CREATE INDEX regulatory_source_monitor_observations_history_idx
    ON public.regulatory_source_monitor_observations (tenant_id, monitor_id, observation_sequence DESC);

DO $$
DECLARE t text;
BEGIN
    FOREACH t IN ARRAY ARRAY[
        'regulatory_source_monitors','regulatory_source_monitor_observations'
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


CREATE OR REPLACE FUNCTION public.regulatory_source_monitor_due_tenants()
RETURNS TABLE (tenant_id uuid)
LANGUAGE sql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $monitor$
    SELECT DISTINCT monitor.tenant_id
      FROM public.regulatory_source_monitors AS monitor
     WHERE monitor.monitor_status = 'ACTIVE'
       AND monitor.next_check_at IS NOT NULL
       AND monitor.next_check_at <= CURRENT_TIMESTAMP;
$monitor$;

REVOKE ALL ON FUNCTION public.regulatory_source_monitor_due_tenants() FROM PUBLIC, app_runtime;
GRANT EXECUTE ON FUNCTION public.regulatory_source_monitor_due_tenants() TO app_control;

CREATE TRIGGER regulatory_source_monitor_observations_immutable
    BEFORE UPDATE OR DELETE ON public.regulatory_source_monitor_observations
    FOR EACH ROW EXECUTE FUNCTION public.prevent_regulatory_evidence_mutation();

GRANT SELECT, INSERT ON TABLE public.regulatory_source_monitors TO app_runtime;
GRANT UPDATE (
    monitor_status, interval_hours, next_check_at, last_checked_at,
    last_response_etag, last_response_last_modified, last_response_sha256,
    last_observation_outcome, change_detected_at, consecutive_failures,
    last_observation_sequence, updated_at
) ON TABLE public.regulatory_source_monitors TO app_runtime;
GRANT SELECT, INSERT ON TABLE public.regulatory_source_monitor_observations TO app_runtime;
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP FUNCTION IF EXISTS public.regulatory_source_monitor_due_tenants();
DROP TRIGGER IF EXISTS regulatory_source_monitor_observations_immutable
    ON public.regulatory_source_monitor_observations;
DROP TABLE IF EXISTS public.regulatory_source_monitor_observations CASCADE;
DROP TABLE IF EXISTS public.regulatory_source_monitors CASCADE;
SQL);
    }
};

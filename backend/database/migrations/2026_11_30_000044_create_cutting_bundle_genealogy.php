<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Cutting bundle genealogy requires PostgreSQL.');
        }

        DB::unprepared(<<<'SQL'
CREATE TABLE public.cutting_bundle_genealogy (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    source_bundle_id uuid NOT NULL,
    target_bundle_id uuid NOT NULL,
    relation_type varchar(16) NOT NULL CHECK (relation_type IN ('SPLIT', 'MERGE')),
    panel_quantity integer NOT NULL CHECK (panel_quantity > 0),
    reason varchar(500) NOT NULL CHECK (length(btrim(reason)) BETWEEN 10 AND 500),
    recorded_by uuid NOT NULL REFERENCES public.users(id) ON DELETE RESTRICT,
    recorded_at timestamptz NOT NULL,
    created_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    FOREIGN KEY (tenant_id, source_bundle_id)
        REFERENCES public.cutting_bundles(tenant_id, id) ON DELETE RESTRICT,
    FOREIGN KEY (tenant_id, target_bundle_id)
        REFERENCES public.cutting_bundles(tenant_id, id) ON DELETE RESTRICT,
    CHECK (source_bundle_id <> target_bundle_id)
);

CREATE INDEX cutting_bundle_genealogy_source_idx
    ON public.cutting_bundle_genealogy (tenant_id, source_bundle_id, created_at);
CREATE INDEX cutting_bundle_genealogy_target_idx
    ON public.cutting_bundle_genealogy (tenant_id, target_bundle_id, created_at);

ALTER TABLE public.cutting_bundle_genealogy ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.cutting_bundle_genealogy FORCE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON public.cutting_bundle_genealogy
    USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
    WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid);

REVOKE ALL ON TABLE public.cutting_bundle_genealogy FROM PUBLIC, app_runtime;
GRANT SELECT, INSERT ON TABLE public.cutting_bundle_genealogy TO app_runtime;

CREATE OR REPLACE FUNCTION public.reject_cutting_bundle_genealogy_mutation()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    RAISE EXCEPTION 'Cutting bundle genealogy is append-only; corrections require compensating lineage records.'
        USING ERRCODE = '55000';
END;
$$;

CREATE TRIGGER cutting_bundle_genealogy_immutable
BEFORE UPDATE OR DELETE ON public.cutting_bundle_genealogy
FOR EACH ROW
EXECUTE FUNCTION public.reject_cutting_bundle_genealogy_mutation();
SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        if (DB::table('cutting_bundle_genealogy')->exists()) {
            throw new RuntimeException('Cutting bundle genealogy contains production lineage; preserve it and use a forward repair.');
        }

        DB::statement('DROP TRIGGER IF EXISTS cutting_bundle_genealogy_immutable ON public.cutting_bundle_genealogy');
        DB::statement('DROP FUNCTION IF EXISTS public.reject_cutting_bundle_genealogy_mutation()');
        DB::statement('DROP TABLE IF EXISTS public.cutting_bundle_genealogy');
    }
};

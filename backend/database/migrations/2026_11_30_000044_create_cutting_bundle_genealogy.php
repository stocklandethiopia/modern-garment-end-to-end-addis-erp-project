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

CREATE OR REPLACE FUNCTION public.validate_cutting_bundle_genealogy()
RETURNS trigger
LANGUAGE plpgsql
AS $
DECLARE
    source_bundle public.cutting_bundles%ROWTYPE;
    target_bundle public.cutting_bundles%ROWTYPE;
    related_panel_quantity bigint;
BEGIN
    IF NEW.relation_type = 'SPLIT' THEN
        SELECT * INTO source_bundle
          FROM public.cutting_bundles
         WHERE tenant_id = NEW.tenant_id AND id = NEW.source_bundle_id;

        IF NOT FOUND OR source_bundle.status <> 'COMPLETED' THEN
            RAISE EXCEPTION 'A split source bundle must be closed after its child bundles are created.';
        END IF;

        SELECT COALESCE(SUM(panel_quantity), 0)
          INTO related_panel_quantity
          FROM public.cutting_bundle_genealogy
         WHERE tenant_id = NEW.tenant_id
           AND source_bundle_id = NEW.source_bundle_id
           AND relation_type = 'SPLIT';

        IF related_panel_quantity <> source_bundle.panel_quantity THEN
            RAISE EXCEPTION 'Split child panel quantities must exactly conserve the source bundle quantity.';
        END IF;

        IF EXISTS (
            SELECT 1
              FROM public.cutting_bundle_genealogy lineage
              JOIN public.cutting_bundles child
                ON child.tenant_id = lineage.tenant_id AND child.id = lineage.target_bundle_id
             WHERE lineage.tenant_id = NEW.tenant_id
               AND lineage.source_bundle_id = NEW.source_bundle_id
               AND lineage.relation_type = 'SPLIT'
               AND (
                    child.production_order_id <> source_bundle.production_order_id
                    OR child.fabric_roll_id <> source_bundle.fabric_roll_id
                    OR child.cut_plan_reference IS DISTINCT FROM source_bundle.cut_plan_reference
                    OR child.marker_reference IS DISTINCT FROM source_bundle.marker_reference
                    OR child.shade_code IS DISTINCT FROM source_bundle.shade_code
                    OR child.size_breakdown <> source_bundle.size_breakdown
                    OR child.status <> 'CUT'
               )
        ) THEN
            RAISE EXCEPTION 'Split child bundles must preserve the source order, roll, shade, marker and size context.';
        END IF;
    ELSE
        SELECT * INTO target_bundle
          FROM public.cutting_bundles
         WHERE tenant_id = NEW.tenant_id AND id = NEW.target_bundle_id;

        IF NOT FOUND OR target_bundle.status <> 'CUT' THEN
            RAISE EXCEPTION 'A merged target bundle must be created in CUT status.';
        END IF;

        SELECT COALESCE(SUM(panel_quantity), 0)
          INTO related_panel_quantity
          FROM public.cutting_bundle_genealogy
         WHERE tenant_id = NEW.tenant_id
           AND target_bundle_id = NEW.target_bundle_id
           AND relation_type = 'MERGE';

        IF related_panel_quantity <> target_bundle.panel_quantity THEN
            RAISE EXCEPTION 'Merged source panel quantities must exactly equal the target bundle quantity.';
        END IF;

        IF EXISTS (
            SELECT 1
              FROM public.cutting_bundle_genealogy lineage
              JOIN public.cutting_bundles source
                ON source.tenant_id = lineage.tenant_id AND source.id = lineage.source_bundle_id
             WHERE lineage.tenant_id = NEW.tenant_id
               AND lineage.target_bundle_id = NEW.target_bundle_id
               AND lineage.relation_type = 'MERGE'
               AND (
                    source.status <> 'COMPLETED'
                    OR source.production_order_id <> target_bundle.production_order_id
                    OR source.fabric_roll_id <> target_bundle.fabric_roll_id
                    OR source.cut_plan_reference IS DISTINCT FROM target_bundle.cut_plan_reference
                    OR source.marker_reference IS DISTINCT FROM target_bundle.marker_reference
                    OR source.shade_code IS DISTINCT FROM target_bundle.shade_code
                    OR source.size_breakdown <> target_bundle.size_breakdown
               )
        ) THEN
            RAISE EXCEPTION 'Merged source bundles must be closed and preserve the target order, roll, shade, marker and size context.';
        END IF;
    END IF;

    RETURN NEW;
END;
$;

CREATE CONSTRAINT TRIGGER cutting_bundle_genealogy_conservation
AFTER INSERT ON public.cutting_bundle_genealogy
DEFERRABLE INITIALLY DEFERRED
FOR EACH ROW
EXECUTE FUNCTION public.validate_cutting_bundle_genealogy();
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
        DB::statement('DROP FUNCTION IF EXISTS public.validate_cutting_bundle_genealogy()');
        DB::statement('DROP FUNCTION IF EXISTS public.reject_cutting_bundle_genealogy_mutation()');
        DB::statement('DROP TABLE IF EXISTS public.cutting_bundle_genealogy');
    }
};

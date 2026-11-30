<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(
            'GRANT UPDATE (sponsor_entity_id, title, problem_statement, objective, target_market, target_consumer, expected_benefit, current_version) ON initiatives TO app_runtime'
        );

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION guard_initiative_versioned_update() RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    content_changed boolean;
    matching_version boolean;
BEGIN
    content_changed :=
        ROW(
            NEW.sponsor_entity_id,
            NEW.title,
            NEW.problem_statement,
            NEW.objective,
            NEW.target_market,
            NEW.target_consumer,
            NEW.expected_benefit
        ) IS DISTINCT FROM ROW(
            OLD.sponsor_entity_id,
            OLD.title,
            OLD.problem_statement,
            OLD.objective,
            OLD.target_market,
            OLD.target_consumer,
            OLD.expected_benefit
        );

    IF content_changed OR NEW.current_version IS DISTINCT FROM OLD.current_version THEN
        IF NEW.current_version <> OLD.current_version + 1 THEN
            RAISE EXCEPTION 'Initiative content changes require exactly one new version.'
                USING ERRCODE = '23514';
        END IF;

        IF NOT (
            (OLD.status = 'DRAFT' AND NEW.status = 'DRAFT')
            OR (OLD.status IN ('PARKED', 'REJECTED') AND NEW.status = 'DRAFT')
        ) THEN
            RAISE EXCEPTION 'Only draft initiatives may be revised; parked or rejected initiatives must be reopened into a new draft version.'
                USING ERRCODE = '23514';
        END IF;

        SELECT EXISTS (
            SELECT 1
            FROM initiative_versions v
            WHERE v.tenant_id = NEW.tenant_id
              AND v.initiative_id = NEW.id
              AND v.version_no = NEW.current_version
              AND v.snapshot->>'code' = NEW.code
              AND v.snapshot->>'initiative_type' = NEW.initiative_type
              AND v.snapshot->>'title' = NEW.title
              AND v.snapshot->>'problem_statement' = NEW.problem_statement
              AND v.snapshot->>'objective' = NEW.objective
              AND v.snapshot->>'target_market' = NEW.target_market
              AND v.snapshot->>'sponsor_entity_id' IS NOT DISTINCT FROM NEW.sponsor_entity_id::text
              AND v.snapshot->>'target_consumer' IS NOT DISTINCT FROM NEW.target_consumer
              AND v.snapshot->>'expected_benefit' IS NOT DISTINCT FROM NEW.expected_benefit
        ) INTO matching_version;

        IF NOT matching_version THEN
            RAISE EXCEPTION 'The new initiative version snapshot must exist and exactly match the updated initiative.'
                USING ERRCODE = '23514';
        END IF;
    END IF;

    RETURN NEW;
END;
$$;

CREATE TRIGGER initiatives_versioned_content_update
BEFORE UPDATE ON initiatives
FOR EACH ROW
EXECUTE FUNCTION guard_initiative_versioned_update();
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS initiatives_versioned_content_update ON initiatives');
        DB::unprepared('DROP FUNCTION IF EXISTS guard_initiative_versioned_update()');

        DB::statement(
            'REVOKE UPDATE (sponsor_entity_id, title, problem_statement, objective, target_market, target_consumer, expected_benefit, current_version) ON initiatives FROM app_runtime'
        );
    }
};

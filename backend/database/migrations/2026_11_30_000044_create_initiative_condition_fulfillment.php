<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Initiative condition fulfillment requires PostgreSQL Row-Level Security.');
        }

        Schema::table('initiative_decisions', function (Blueprint $table): void {
            $table->unique(
                ['tenant_id', 'initiative_id', 'id'],
                'initiative_decisions_tenant_initiative_decision_uq',
            );
        });

        DB::statement("CREATE UNIQUE INDEX initiative_condition_final_approval_uq
            ON initiative_decisions (tenant_id, initiative_id)
            WHERE decision = 'CONDITIONS_FULFILLED_APPROVED'");

        Schema::create('initiative_conditions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('initiative_id');
            $table->uuid('conditional_decision_id');
            $table->unsignedInteger('initiative_version');
            $table->unsignedSmallInteger('condition_no');
            $table->text('condition_text');
            $table->string('status', 20)->default('OPEN');
            $table->uuid('owner_user_id');
            $table->uuid('conditional_approver_id');
            $table->date('due_date');
            $table->uuid('submitted_by')->nullable();
            $table->timestampTz('submitted_at')->nullable();
            $table->string('evidence_reference', 1000)->nullable();
            $table->text('evidence_summary')->nullable();
            $table->text('submission_reason')->nullable();
            $table->uuid('reviewed_by')->nullable();
            $table->timestampTz('reviewed_at')->nullable();
            $table->text('review_reason')->nullable();
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
            $table->unique(['tenant_id', 'id'], 'initiative_conditions_tenant_id_uq');
            $table->unique(
                ['tenant_id', 'initiative_id', 'condition_no'],
                'initiative_conditions_number_uq',
            );
            $table->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete();
            $table->foreign(['tenant_id', 'initiative_id'])
                ->references(['tenant_id', 'id'])->on('initiatives')->restrictOnDelete();
            $table->foreign(['tenant_id', 'initiative_id', 'conditional_decision_id'])
                ->references(['tenant_id', 'initiative_id', 'id'])
                ->on('initiative_decisions')->restrictOnDelete();
            $table->foreign(['tenant_id', 'initiative_id', 'initiative_version'])
                ->references(['tenant_id', 'initiative_id', 'version_no'])
                ->on('initiative_versions')->restrictOnDelete();
            $table->foreign('owner_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('conditional_approver_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('submitted_by')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('reviewed_by')->references('id')->on('users')->restrictOnDelete();
            $table->index(['tenant_id', 'initiative_id', 'status'], 'initiative_conditions_status_idx');
            $table->index(['tenant_id', 'conditional_decision_id'], 'initiative_conditions_decision_idx');
        });

        Schema::create('initiative_condition_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('condition_id');
            $table->string('event_key', 180);
            $table->string('event_type', 32);
            $table->uuid('actor_user_id');
            $table->jsonb('details')->default(DB::raw("'{}'::jsonb"));
            $table->timestampTz('occurred_at');
            $table->unique(['tenant_id', 'id'], 'initiative_condition_events_tenant_id_uq');
            $table->unique(['tenant_id', 'event_key'], 'initiative_condition_events_event_key_uq');
            $table->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete();
            $table->foreign(['tenant_id', 'condition_id'])
                ->references(['tenant_id', 'id'])->on('initiative_conditions')->restrictOnDelete();
            $table->foreign('actor_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->index(['tenant_id', 'condition_id', 'occurred_at'], 'initiative_condition_events_history_idx');
        });

        DB::unprepared(<<<'SQL'
ALTER TABLE initiative_conditions
    ADD CONSTRAINT initiative_conditions_text_chk
        CHECK (LENGTH(TRIM(condition_text)) BETWEEN 5 AND 500),
    ADD CONSTRAINT initiative_conditions_status_chk
        CHECK (status IN ('OPEN', 'SUBMITTED', 'RETURNED', 'VERIFIED')),
    ADD CONSTRAINT initiative_conditions_evidence_state_chk
        CHECK (
            (
                status = 'OPEN'
                AND submitted_by IS NULL
                AND submitted_at IS NULL
                AND evidence_reference IS NULL
                AND evidence_summary IS NULL
                AND submission_reason IS NULL
                AND reviewed_by IS NULL
                AND reviewed_at IS NULL
                AND review_reason IS NULL
            )
            OR
            (
                status = 'SUBMITTED'
                AND submitted_by IS NOT NULL
                AND submitted_at IS NOT NULL
                AND evidence_reference IS NOT NULL
                AND LENGTH(TRIM(evidence_reference)) > 0
                AND evidence_summary IS NOT NULL
                AND LENGTH(TRIM(evidence_summary)) >= 10
                AND submission_reason IS NOT NULL
                AND LENGTH(TRIM(submission_reason)) >= 10
                AND reviewed_by IS NULL
                AND reviewed_at IS NULL
                AND review_reason IS NULL
            )
            OR
            (
                status IN ('RETURNED', 'VERIFIED')
                AND submitted_by IS NOT NULL
                AND submitted_at IS NOT NULL
                AND evidence_reference IS NOT NULL
                AND LENGTH(TRIM(evidence_reference)) > 0
                AND evidence_summary IS NOT NULL
                AND LENGTH(TRIM(evidence_summary)) >= 10
                AND submission_reason IS NOT NULL
                AND LENGTH(TRIM(submission_reason)) >= 10
                AND reviewed_by IS NOT NULL
                AND reviewed_at IS NOT NULL
                AND review_reason IS NOT NULL
                AND LENGTH(TRIM(review_reason)) >= 10
            )
        );

ALTER TABLE initiative_condition_events
    ADD CONSTRAINT initiative_condition_events_type_chk
        CHECK (event_type IN ('CREATED', 'EVIDENCE_SUBMITTED', 'RETURNED', 'VERIFIED')),
    ADD CONSTRAINT initiative_condition_events_details_chk
        CHECK (jsonb_typeof(details) = 'object');

CREATE OR REPLACE FUNCTION public.guard_initiative_condition_insert()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    initiative_row record;
    decision_row record;
BEGIN
    SELECT owner_user_id, current_version, status
    INTO initiative_row
    FROM initiatives
    WHERE tenant_id = NEW.tenant_id
      AND id = NEW.initiative_id;

    IF NOT FOUND
        OR initiative_row.owner_user_id IS DISTINCT FROM NEW.owner_user_id
        OR initiative_row.current_version IS DISTINCT FROM NEW.initiative_version
        OR initiative_row.status <> 'CONDITIONALLY_APPROVED' THEN
        RAISE EXCEPTION 'Initiative condition does not match a conditionally approved owner/version.'
            USING ERRCODE = '23514';
    END IF;

    SELECT stage, decision, decided_by, initiative_version, review_date, actions
    INTO decision_row
    FROM initiative_decisions
    WHERE tenant_id = NEW.tenant_id
      AND initiative_id = NEW.initiative_id
      AND id = NEW.conditional_decision_id;

    IF NOT FOUND
        OR decision_row.stage <> 'ASSESSMENT'
        OR decision_row.decision <> 'APPROVE_CONDITIONAL'
        OR decision_row.decided_by IS DISTINCT FROM NEW.conditional_approver_id
        OR NULLIF(current_setting('app.current_user_id', true), '')::uuid IS DISTINCT FROM NEW.conditional_approver_id
        OR NEW.conditional_approver_id = NEW.owner_user_id
        OR NOT EXISTS (
            SELECT 1
            FROM tenant_memberships membership
            WHERE membership.tenant_id = NEW.tenant_id
              AND membership.user_id = NEW.conditional_approver_id
              AND membership.status = 'ACTIVE'
              AND membership.membership_role IN ('OWNER', 'ADMIN')
        )
        OR decision_row.initiative_version IS DISTINCT FROM NEW.initiative_version
        OR decision_row.review_date IS DISTINCT FROM NEW.due_date
        OR jsonb_typeof(decision_row.actions) <> 'array'
        OR jsonb_array_length(decision_row.actions) < NEW.condition_no
        OR decision_row.actions ->> (NEW.condition_no - 1) IS DISTINCT FROM NEW.condition_text
        OR NEW.status <> 'OPEN' THEN
        RAISE EXCEPTION 'Initiative condition must exactly match an approved conditional decision action.'
            USING ERRCODE = '23514';
    END IF;

    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION public.verify_initiative_condition_set_complete()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    expected_count integer;
    actual_count integer;
BEGIN
    SELECT jsonb_array_length(actions)
    INTO expected_count
    FROM initiative_decisions
    WHERE tenant_id = NEW.tenant_id
      AND initiative_id = NEW.initiative_id
      AND id = NEW.conditional_decision_id;

    SELECT COUNT(*)::integer
    INTO actual_count
    FROM initiative_conditions
    WHERE tenant_id = NEW.tenant_id
      AND conditional_decision_id = NEW.conditional_decision_id;

    IF expected_count IS NULL OR actual_count <> expected_count THEN
        RAISE EXCEPTION 'Every approved conditional action must materialize as exactly one initiative condition.'
            USING ERRCODE = '23514';
    END IF;

    RETURN NULL;
END;
$$;

CREATE TRIGGER initiative_conditions_insert_guard
BEFORE INSERT ON initiative_conditions
FOR EACH ROW
EXECUTE FUNCTION public.guard_initiative_condition_insert();

CREATE CONSTRAINT TRIGGER initiative_condition_set_complete
AFTER INSERT ON initiative_conditions
DEFERRABLE INITIALLY DEFERRED
FOR EACH ROW
EXECUTE FUNCTION public.verify_initiative_condition_set_complete();

CREATE OR REPLACE FUNCTION public.guard_initiative_condition_transition()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    authenticated_actor_id uuid;
BEGIN
    authenticated_actor_id := NULLIF(current_setting('app.current_user_id', true), '')::uuid;

    IF ROW(
        OLD.tenant_id,
        OLD.id,
        OLD.initiative_id,
        OLD.conditional_decision_id,
        OLD.initiative_version,
        OLD.condition_no,
        OLD.condition_text,
        OLD.owner_user_id,
        OLD.conditional_approver_id,
        OLD.due_date,
        OLD.created_at
    ) IS DISTINCT FROM ROW(
        NEW.tenant_id,
        NEW.id,
        NEW.initiative_id,
        NEW.conditional_decision_id,
        NEW.initiative_version,
        NEW.condition_no,
        NEW.condition_text,
        NEW.owner_user_id,
        NEW.conditional_approver_id,
        NEW.due_date,
        NEW.created_at
    ) THEN
        RAISE EXCEPTION 'Initiative condition identity and approved wording are immutable.'
            USING ERRCODE = '55000';
    END IF;

    IF OLD.status IN ('OPEN', 'RETURNED')
        AND NEW.status = 'SUBMITTED'
        AND NEW.submitted_by IS NOT NULL
        AND NEW.submitted_at IS NOT NULL
        AND NEW.evidence_reference IS NOT NULL
        AND NEW.evidence_summary IS NOT NULL
        AND NEW.submission_reason IS NOT NULL
        AND NEW.reviewed_by IS NULL
        AND NEW.reviewed_at IS NULL
        AND NEW.review_reason IS NULL
        AND authenticated_actor_id IS NOT NULL
        AND NEW.submitted_by IS NOT DISTINCT FROM authenticated_actor_id
        AND NEW.submitted_by IS NOT DISTINCT FROM NEW.owner_user_id
        AND EXISTS (
            SELECT 1
            FROM tenant_memberships membership
            WHERE membership.tenant_id = NEW.tenant_id
              AND membership.user_id = authenticated_actor_id
              AND membership.status = 'ACTIVE'
        ) THEN
        RETURN NEW;
    END IF;

    IF OLD.status = 'SUBMITTED'
        AND NEW.status IN ('RETURNED', 'VERIFIED')
        AND ROW(
            OLD.submitted_by,
            OLD.submitted_at,
            OLD.evidence_reference,
            OLD.evidence_summary,
            OLD.submission_reason
        ) IS NOT DISTINCT FROM ROW(
            NEW.submitted_by,
            NEW.submitted_at,
            NEW.evidence_reference,
            NEW.evidence_summary,
            NEW.submission_reason
        )
        AND NEW.reviewed_by IS NOT NULL
        AND NEW.reviewed_at IS NOT NULL
        AND NEW.review_reason IS NOT NULL
        AND authenticated_actor_id IS NOT NULL
        AND NEW.reviewed_by IS NOT DISTINCT FROM authenticated_actor_id
        AND authenticated_actor_id <> NEW.owner_user_id
        AND authenticated_actor_id <> NEW.conditional_approver_id
        AND EXISTS (
            SELECT 1
            FROM tenant_memberships membership
            WHERE membership.tenant_id = NEW.tenant_id
              AND membership.user_id = authenticated_actor_id
              AND membership.status = 'ACTIVE'
              AND membership.membership_role IN ('OWNER', 'ADMIN')
        ) THEN
        RETURN NEW;
    END IF;

    RAISE EXCEPTION 'Invalid initiative condition transition; use the governed submit or review command.'
        USING ERRCODE = '55000';
END;
$$;

CREATE TRIGGER initiative_conditions_state_guard
BEFORE UPDATE ON initiative_conditions
FOR EACH ROW
EXECUTE FUNCTION public.guard_initiative_condition_transition();

CREATE OR REPLACE FUNCTION public.prevent_initiative_condition_event_mutation()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    RAISE EXCEPTION 'Initiative condition events are append-only; write a compensating event instead.'
        USING ERRCODE = '55000';
END;
$$;

CREATE TRIGGER initiative_condition_events_append_only
BEFORE UPDATE OR DELETE ON initiative_condition_events
FOR EACH ROW
EXECUTE FUNCTION public.prevent_initiative_condition_event_mutation();

CREATE OR REPLACE FUNCTION public.verify_initiative_conditional_approval()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    conditional_decision_uuid uuid;
    expected_count integer;
    actual_count integer;
    decision_stage text;
    decision_kind text;
BEGIN
    IF NEW.status <> 'CONDITIONALLY_APPROVED' THEN
        RETURN NULL;
    END IF;

    SELECT id, jsonb_array_length(actions), stage, decision
    INTO conditional_decision_uuid, expected_count, decision_stage, decision_kind
    FROM initiative_decisions
    WHERE tenant_id = NEW.tenant_id
      AND initiative_id = NEW.id
    ORDER BY decided_at DESC
    LIMIT 1;

    IF NOT FOUND
        OR expected_count IS NULL
        OR expected_count < 1
        OR decision_stage IS DISTINCT FROM 'ASSESSMENT'
        OR decision_kind IS DISTINCT FROM 'APPROVE_CONDITIONAL' THEN
        RAISE EXCEPTION 'A conditional approval status requires the latest immutable decision to be APPROVE_CONDITIONAL.'
            USING ERRCODE = '23514';
    END IF;

    SELECT COUNT(*)::integer
    INTO actual_count
    FROM initiative_conditions conditions
    WHERE conditions.tenant_id = NEW.tenant_id
      AND conditions.initiative_id = NEW.id
      AND conditions.conditional_decision_id = conditional_decision_uuid;

    IF actual_count <> expected_count THEN
        RAISE EXCEPTION 'A conditionally approved initiative requires one persisted condition for every approved action.'
            USING ERRCODE = '23514';
    END IF;

    RETURN NULL;
END;
$$;

CREATE CONSTRAINT TRIGGER initiative_conditional_approval_guard
AFTER UPDATE ON initiatives
DEFERRABLE INITIALLY DEFERRED
FOR EACH ROW
EXECUTE FUNCTION public.verify_initiative_conditional_approval();

CREATE OR REPLACE FUNCTION public.guard_initiative_conditional_status_transition()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    IF OLD.status = 'CONDITIONALLY_APPROVED' AND NEW.status <> OLD.status THEN
        IF NEW.status <> 'APPROVED'
            OR EXISTS (
                SELECT 1
                FROM initiative_conditions conditions
                WHERE conditions.tenant_id = NEW.tenant_id
                  AND conditions.initiative_id = NEW.id
                  AND conditions.status <> 'VERIFIED'
            )
            OR NOT EXISTS (
                SELECT 1
                FROM initiative_decisions decisions
                WHERE decisions.tenant_id = NEW.tenant_id
                  AND decisions.initiative_id = NEW.id
                  AND decisions.decision = 'CONDITIONS_FULFILLED_APPROVED'
            ) THEN
            RAISE EXCEPTION 'A conditional approval can become approved only after every condition is independently verified.'
                USING ERRCODE = '23514';
        END IF;
    END IF;

    RETURN NEW;
END;
$$;

CREATE TRIGGER initiative_conditional_status_transition_guard
BEFORE UPDATE OF status ON initiatives
FOR EACH ROW
EXECUTE FUNCTION public.guard_initiative_conditional_status_transition();

CREATE OR REPLACE FUNCTION public.guard_initiative_final_condition_decision_insert()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    authenticated_actor_id uuid;
    initiative_owner_id uuid;
    conditional_approver_id uuid;
    conditional_version integer;
BEGIN
    IF NEW.decision <> 'CONDITIONS_FULFILLED_APPROVED' THEN
        RETURN NEW;
    END IF;

    authenticated_actor_id := NULLIF(current_setting('app.current_user_id', true), '')::uuid;

    SELECT owner_user_id
    INTO initiative_owner_id
    FROM initiatives
    WHERE tenant_id = NEW.tenant_id
      AND id = NEW.initiative_id
      AND status = 'CONDITIONALLY_APPROVED';

    IF NOT FOUND
        OR authenticated_actor_id IS NULL
        OR NEW.decided_by IS DISTINCT FROM authenticated_actor_id
        OR NEW.stage <> 'CONDITION_FULFILLMENT'
        OR NEW.initiative_version IS NULL
        OR authenticated_actor_id = initiative_owner_id
        OR NOT EXISTS (
            SELECT 1
            FROM tenant_memberships membership
            WHERE membership.tenant_id = NEW.tenant_id
              AND membership.user_id = authenticated_actor_id
              AND membership.status = 'ACTIVE'
              AND membership.membership_role IN ('OWNER', 'ADMIN')
        ) THEN
        RAISE EXCEPTION 'Final conditional approval must be recorded by the authenticated independent tenant approver.'
            USING ERRCODE = '23514';
    END IF;

    SELECT decided_by, initiative_version
    INTO conditional_approver_id, conditional_version
    FROM initiative_decisions
    WHERE tenant_id = NEW.tenant_id
      AND initiative_id = NEW.initiative_id
      AND decision = 'APPROVE_CONDITIONAL'
    ORDER BY decided_at DESC
    LIMIT 1;

    IF NOT FOUND
        OR conditional_approver_id IS NULL
        OR authenticated_actor_id = conditional_approver_id
        OR conditional_version IS DISTINCT FROM NEW.initiative_version
        OR EXISTS (
            SELECT 1
            FROM initiative_conditions conditions
            WHERE conditions.tenant_id = NEW.tenant_id
              AND conditions.initiative_id = NEW.initiative_id
              AND conditions.status <> 'VERIFIED'
        ) THEN
        RAISE EXCEPTION 'Final conditional approval requires the original decision and every verified condition.'
            USING ERRCODE = '23514';
    END IF;

    RETURN NEW;
END;
$$;

CREATE TRIGGER initiative_final_condition_decision_guard
BEFORE INSERT ON initiative_decisions
FOR EACH ROW
EXECUTE FUNCTION public.guard_initiative_final_condition_decision_insert();

CREATE OR REPLACE FUNCTION public.guard_initiative_condition_event_insert()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    authenticated_actor_id uuid;
    condition_row record;
BEGIN
    authenticated_actor_id := NULLIF(current_setting('app.current_user_id', true), '')::uuid;

    SELECT status, owner_user_id, conditional_approver_id, submitted_by, reviewed_by
    INTO condition_row
    FROM initiative_conditions
    WHERE tenant_id = NEW.tenant_id
      AND id = NEW.condition_id;

    IF NOT FOUND OR authenticated_actor_id IS NULL
        OR NEW.actor_user_id IS DISTINCT FROM authenticated_actor_id THEN
        RAISE EXCEPTION 'Initiative condition event actor must match the authenticated tenant user.'
            USING ERRCODE = '23514';
    END IF;

    IF NOT (
        (NEW.event_type = 'CREATED'
            AND condition_row.status = 'OPEN'
            AND authenticated_actor_id = condition_row.conditional_approver_id)
        OR (NEW.event_type = 'EVIDENCE_SUBMITTED'
            AND condition_row.status = 'SUBMITTED'
            AND authenticated_actor_id = condition_row.owner_user_id
            AND condition_row.submitted_by = authenticated_actor_id)
        OR (NEW.event_type = 'RETURNED'
            AND condition_row.status = 'RETURNED'
            AND condition_row.reviewed_by = authenticated_actor_id)
        OR (NEW.event_type = 'VERIFIED'
            AND condition_row.status = 'VERIFIED'
            AND condition_row.reviewed_by = authenticated_actor_id)
    ) THEN
        RAISE EXCEPTION 'Initiative condition event type does not match the persisted actor and condition state.'
            USING ERRCODE = '23514';
    END IF;

    RETURN NEW;
END;
$$;

CREATE TRIGGER initiative_condition_event_insert_guard
BEFORE INSERT ON initiative_condition_events
FOR EACH ROW
EXECUTE FUNCTION public.guard_initiative_condition_event_insert();

ALTER TABLE initiative_conditions ENABLE ROW LEVEL SECURITY;
ALTER TABLE initiative_conditions FORCE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation_initiative_conditions ON initiative_conditions
    USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
    WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid);

ALTER TABLE initiative_condition_events ENABLE ROW LEVEL SECURITY;
ALTER TABLE initiative_condition_events FORCE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation_initiative_condition_events ON initiative_condition_events
    USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
    WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid);

REVOKE ALL ON initiative_conditions, initiative_condition_events FROM PUBLIC, app_runtime;
GRANT SELECT, INSERT ON initiative_conditions TO app_runtime;
GRANT UPDATE (
    status,
    submitted_by,
    submitted_at,
    evidence_reference,
    evidence_summary,
    submission_reason,
    reviewed_by,
    reviewed_at,
    review_reason,
    updated_at
) ON initiative_conditions TO app_runtime;
GRANT SELECT, INSERT ON initiative_condition_events TO app_runtime;
SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        if (Schema::hasTable('initiative_conditions') && DB::table('initiative_conditions')->exists()) {
            throw new RuntimeException('Cannot roll back persisted initiative condition evidence or approval history.');
        }

        DB::statement('DROP TRIGGER IF EXISTS initiative_condition_events_append_only ON initiative_condition_events');
        DB::statement('DROP TRIGGER IF EXISTS initiative_conditional_status_transition_guard ON initiatives');
        DB::statement('DROP TRIGGER IF EXISTS initiative_final_condition_decision_guard ON initiative_decisions');
        DB::statement('DROP TRIGGER IF EXISTS initiative_condition_event_insert_guard ON initiative_condition_events');
        DB::statement('DROP TRIGGER IF EXISTS initiative_conditional_approval_guard ON initiatives');
        DB::statement('DROP TRIGGER IF EXISTS initiative_condition_set_complete ON initiative_conditions');
        DB::statement('DROP TRIGGER IF EXISTS initiative_conditions_insert_guard ON initiative_conditions');
        DB::statement('DROP TRIGGER IF EXISTS initiative_conditions_state_guard ON initiative_conditions');
        DB::statement('DROP FUNCTION IF EXISTS public.prevent_initiative_condition_event_mutation()');
        DB::statement('DROP FUNCTION IF EXISTS public.guard_initiative_conditional_status_transition()');
        DB::statement('DROP FUNCTION IF EXISTS public.guard_initiative_final_condition_decision_insert()');
        DB::statement('DROP FUNCTION IF EXISTS public.guard_initiative_condition_event_insert()');
        DB::statement('DROP FUNCTION IF EXISTS public.verify_initiative_conditional_approval()');
        DB::statement('DROP FUNCTION IF EXISTS public.verify_initiative_condition_set_complete()');
        DB::statement('DROP FUNCTION IF EXISTS public.guard_initiative_condition_insert()');
        DB::statement('DROP FUNCTION IF EXISTS public.guard_initiative_condition_transition()');
        Schema::dropIfExists('initiative_condition_events');
        Schema::dropIfExists('initiative_conditions');
        DB::statement('DROP INDEX IF EXISTS initiative_condition_final_approval_uq');
        DB::statement('ALTER TABLE initiative_decisions DROP CONSTRAINT IF EXISTS initiative_decisions_tenant_initiative_decision_uq');
    }
};

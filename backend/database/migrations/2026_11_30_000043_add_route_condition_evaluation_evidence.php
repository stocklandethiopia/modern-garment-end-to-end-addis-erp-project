<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Route condition evidence requires PostgreSQL.');
        }

        DB::unprepared(<<<'SQL'
ALTER TABLE public.production_order_operations
    ADD COLUMN condition_decision varchar(24) NOT NULL DEFAULT 'LEGACY_UNEVALUATED',
    ADD COLUMN condition_evidence jsonb NOT NULL DEFAULT '{}'::jsonb,
    ADD COLUMN condition_evaluated_at timestamptz;

ALTER TABLE public.production_order_operations
    ADD CONSTRAINT production_operation_condition_evidence_check
    CHECK (
        condition_decision IN ('LEGACY_UNEVALUATED', 'UNCONDITIONAL', 'APPLICABLE', 'NOT_APPLICABLE')
        AND jsonb_typeof(condition_evidence) = 'object'
        AND (
            (
                condition_decision = 'LEGACY_UNEVALUATED'
                AND condition_evaluated_at IS NULL
                AND condition_evidence = '{}'::jsonb
            )
            OR
            (
                condition_decision <> 'LEGACY_UNEVALUATED'
                AND condition_evaluated_at IS NOT NULL
                AND condition_evidence ? 'sha256'
                AND condition_evidence->>'sha256' ~ '^[0-9a-f]{64}$'
            )
        )
        AND (condition_decision <> 'NOT_APPLICABLE' OR status = 'SKIPPED')
    );

CREATE OR REPLACE FUNCTION public.guard_production_operation_condition_evidence()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    IF ROW(OLD.condition_decision, OLD.condition_evidence, OLD.condition_evaluated_at)
        IS DISTINCT FROM
       ROW(NEW.condition_decision, NEW.condition_evidence, NEW.condition_evaluated_at) THEN
        RAISE EXCEPTION 'Production route condition evidence is immutable.'
            USING ERRCODE = '55000';
    END IF;

    RETURN NEW;
END;
$$;

CREATE TRIGGER production_operation_condition_evidence_immutable
BEFORE UPDATE ON public.production_order_operations
FOR EACH ROW
EXECUTE FUNCTION public.guard_production_operation_condition_evidence();
SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        if (DB::table('production_order_operations')
            ->where('condition_decision', '<>', 'LEGACY_UNEVALUATED')
            ->exists()) {
            throw new RuntimeException(
                'Cannot remove evaluated route condition evidence after production-order creation.'
            );
        }

        DB::statement('DROP TRIGGER IF EXISTS production_operation_condition_evidence_immutable ON public.production_order_operations');
        DB::statement('DROP FUNCTION IF EXISTS public.guard_production_operation_condition_evidence()');
        DB::statement('ALTER TABLE public.production_order_operations DROP CONSTRAINT IF EXISTS production_operation_condition_evidence_check');
        DB::statement('ALTER TABLE public.production_order_operations DROP COLUMN IF EXISTS condition_evaluated_at');
        DB::statement('ALTER TABLE public.production_order_operations DROP COLUMN IF EXISTS condition_evidence');
        DB::statement('ALTER TABLE public.production_order_operations DROP COLUMN IF EXISTS condition_decision');
    }
};

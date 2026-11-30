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
            throw new RuntimeException('Market insight review requires PostgreSQL Row-Level Security.');
        }

        Schema::create('market_insight_reviews', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('market_insight_id');
            $table->unsignedInteger('review_no');
            $table->string('decision', 12);
            $table->text('reason');
            $table->string('permitted_use_evidence_reference', 1000)->nullable();
            $table->boolean('permitted_use_confirmed');
            $table->boolean('privacy_purpose_confirmed');
            $table->uuid('reviewed_by');
            $table->string('idempotency_key', 160);
            $table->char('payload_sha256', 64);
            $table->timestampTz('reviewed_at');
            $table->timestampTz('created_at');
            $table->unique(['tenant_id', 'id'], 'market_insight_reviews_tenant_id_uq');
            $table->unique(
                ['tenant_id', 'market_insight_id', 'review_no'],
                'market_insight_reviews_sequence_uq',
            );
            $table->unique(['tenant_id', 'idempotency_key'], 'market_insight_reviews_idempotency_uq');
            $table->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete();
            $table->foreign(['tenant_id', 'market_insight_id'])
                ->references(['tenant_id', 'id'])->on('market_insights')->restrictOnDelete();
            $table->foreign('reviewed_by')->references('id')->on('users')->restrictOnDelete();
            $table->index(
                ['tenant_id', 'market_insight_id', 'review_no'],
                'market_insight_reviews_latest_idx',
            );
        });

        DB::unprepared(<<<'SQL'
ALTER TABLE market_insight_reviews
    ADD CONSTRAINT market_insight_reviews_number_chk
        CHECK (review_no > 0),
    ADD CONSTRAINT market_insight_reviews_decision_chk
        CHECK (decision IN ('VALIDATE', 'REJECT', 'REVOKE')),
    ADD CONSTRAINT market_insight_reviews_reason_chk
        CHECK (LENGTH(TRIM(reason)) >= 10),
    ADD CONSTRAINT market_insight_reviews_validate_chk
        CHECK (
            decision <> 'VALIDATE'
            OR (
                permitted_use_evidence_reference IS NOT NULL
                AND LENGTH(TRIM(permitted_use_evidence_reference)) >= 5
                AND permitted_use_confirmed
                AND privacy_purpose_confirmed
            )
        ),
    ADD CONSTRAINT market_insight_reviews_idempotency_chk
        CHECK (LENGTH(TRIM(idempotency_key)) BETWEEN 8 AND 160),
    ADD CONSTRAINT market_insight_reviews_hash_chk
        CHECK (payload_sha256 ~ '^[a-f0-9]{64}$');
SQL);

        DB::statement('ALTER TABLE market_insight_reviews ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE market_insight_reviews FORCE ROW LEVEL SECURITY');
        DB::statement("CREATE POLICY tenant_isolation_market_insight_reviews
            ON market_insight_reviews
            USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
            WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");

        DB::statement('REVOKE ALL ON market_insight_reviews FROM app_runtime');
        DB::statement('GRANT SELECT, INSERT ON market_insight_reviews TO app_runtime');

        DB::statement('CREATE TRIGGER market_insight_reviews_append_only
            BEFORE UPDATE OR DELETE ON market_insight_reviews
            FOR EACH ROW EXECUTE FUNCTION prevent_initiative_history_mutation()');
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS market_insight_reviews_append_only ON market_insight_reviews');
        Schema::dropIfExists('market_insight_reviews');
    }
};

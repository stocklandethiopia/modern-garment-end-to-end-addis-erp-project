<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE inventory_transactions
    ADD COLUMN idempotency_payload_sha256 varchar(64),
    ADD COLUMN idempotency_payload_version smallint NOT NULL DEFAULT 0;

ALTER TABLE inventory_transactions
    ADD CONSTRAINT inventory_transactions_idempotency_payload_check
    CHECK (
        (idempotency_payload_version = 0 AND idempotency_payload_sha256 IS NULL)
        OR
        (idempotency_payload_version = 1
            AND idempotency_payload_sha256 IS NOT NULL
            AND idempotency_payload_sha256 ~ '^[0-9a-f]{64}$')
    );

COMMENT ON COLUMN inventory_transactions.idempotency_payload_sha256 IS
    'SHA-256 of canonical movement command payload; NULL is reserved for pre-fingerprint legacy rows.';
COMMENT ON COLUMN inventory_transactions.idempotency_payload_version IS
    'Canonical command fingerprint version. Version 0 identifies legacy movements without a verified payload hash.';
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE inventory_transactions
    DROP CONSTRAINT IF EXISTS inventory_transactions_idempotency_payload_check,
    DROP COLUMN IF EXISTS idempotency_payload_sha256,
    DROP COLUMN IF EXISTS idempotency_payload_version;
SQL);
    }
};

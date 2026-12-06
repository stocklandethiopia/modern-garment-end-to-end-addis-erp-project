#!/usr/bin/env bash
set -euo pipefail

REPO_ROOT="$(git rev-parse --show-toplevel)"
BASELINE_SHA="${CANONICAL_UPGRADE_BASELINE_SHA:?Set canonical delivery baseline SHA}"
UPGRADE_DB_NAME="${UPGRADE_DB_NAME:-garment_erp_upgrade}"
ROLLBACK_DB_NAME="${UPGRADE_DB_NAME}_rollback"
ADMIN_PASSWORD="${POSTGRES_ADMIN_PASSWORD:?Set PostgreSQL administrative password}"
MIGRATION_USER="${MIGRATION_DB_USERNAME:-erp_migrator}"
MIGRATION_PASSWORD="${MIGRATION_DB_PASSWORD:?Set migration role password}"
APP_KEY_VALUE="${APP_KEY:-base64:MDEyMzQ1Njc4OWFiY2RlZjAxMjM0NTY3ODlhYmNkZWY=}"
PG_HOST="${PGHOST:-localhost}"
PG_USER="${PGUSER:-postgres}"
PG_PORT="${PGPORT:-5432}"
BASELINE_DIR="$(mktemp -d /tmp/erp-upgrade-baseline.XXXXXX)"
CATALOG_FILE="${RUNNER_TEMP:-/tmp}/erp-post-upgrade-catalog.json"

if ! [[ "$BASELINE_SHA" =~ ^[0-9a-f]{40}$ ]]; then
  echo "Canonical baseline must be a full 40-character Git SHA." >&2
  exit 2
fi
if ! [[ "$UPGRADE_DB_NAME" =~ ^[a-z][a-z0-9_]{0,62}$ ]] || (( ${#UPGRADE_DB_NAME} + 9 > 63 )); then
  echo "Unsafe upgrade database name or rollback database name exceeds PostgreSQL identifier limits." >&2
  exit 2
fi
if ! [[ "$MIGRATION_USER" =~ ^[a-z][a-z0-9_]{0,62}$ ]]; then
  echo "Unsafe migration role name." >&2
  exit 2
fi

cleanup() {
  git -C "$REPO_ROOT" worktree remove --force "$BASELINE_DIR" >/dev/null 2>&1 || true
  PGPASSWORD="$ADMIN_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d postgres \
    -v ON_ERROR_STOP=1 -c "DROP DATABASE IF EXISTS \"$ROLLBACK_DB_NAME\" WITH (FORCE)" >/dev/null 2>&1 || true
  PGPASSWORD="$ADMIN_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d postgres \
    -v ON_ERROR_STOP=1 -c "DROP DATABASE IF EXISTS \"$UPGRADE_DB_NAME\" WITH (FORCE)" >/dev/null 2>&1 || true
  rm -rf "$BASELINE_DIR"
}
trap cleanup EXIT

echo "Fetch canonical pre-train baseline $BASELINE_SHA"
git -C "$REPO_ROOT" fetch --no-tags origin "$BASELINE_SHA"

echo "Create isolated PostgreSQL upgrade database"
PGPASSWORD="$ADMIN_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d postgres \
  -v ON_ERROR_STOP=1 -c "DROP DATABASE IF EXISTS \"$UPGRADE_DB_NAME\" WITH (FORCE)"
PGPASSWORD="$ADMIN_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d postgres \
  -v ON_ERROR_STOP=1 -c "CREATE DATABASE \"$UPGRADE_DB_NAME\" OWNER \"$MIGRATION_USER\""

echo "Create a worktree at the canonical baseline"
git -C "$REPO_ROOT" worktree add --detach "$BASELINE_DIR" "$BASELINE_SHA"
cp "$BASELINE_DIR/backend/.env.example" "$BASELINE_DIR/backend/.env"

echo "Install the baseline application's locked dependency graph"
(
  cd "$BASELINE_DIR/backend"
  composer install --no-interaction --prefer-dist --no-progress
)

echo "Migrate the disposable database using baseline code"
(
  cd "$BASELINE_DIR/backend"
  APP_ENV=testing APP_KEY="$APP_KEY_VALUE" APP_DEBUG=false \
    DB_CONNECTION=pgsql_migrator DB_HOST="$PG_HOST" DB_PORT="$PG_PORT" DB_DATABASE="$UPGRADE_DB_NAME" \
    MIGRATION_DB_USERNAME="$MIGRATION_USER" MIGRATION_DB_PASSWORD="$MIGRATION_PASSWORD" \
    php artisan migrate:fresh --force
)

BASELINE_LAST="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$UPGRADE_DB_NAME" -Atc \
  "SELECT migration FROM public.migrations ORDER BY batch DESC, migration DESC LIMIT 1")"
EXPECTED_BASELINE="2026_11_26_000032_add_platform_entitlements_and_tenant_lifecycle"
if [[ "$BASELINE_LAST" != "$EXPECTED_BASELINE" ]]; then
  echo "Baseline ended at '$BASELINE_LAST'; expected '$EXPECTED_BASELINE'." >&2
  exit 1
fi

echo "Apply the candidate migration train to the existing baseline database"
(
  cd "$REPO_ROOT/backend"
  APP_ENV=testing APP_KEY="$APP_KEY_VALUE" APP_DEBUG=false \
    DB_CONNECTION=pgsql_migrator DB_HOST="$PG_HOST" DB_PORT="$PG_PORT" DB_DATABASE="$UPGRADE_DB_NAME" \
    MIGRATION_DB_USERNAME="$MIGRATION_USER" MIGRATION_DB_PASSWORD="$MIGRATION_PASSWORD" \
    php artisan migrate --force
)

TRAIN_COUNT="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$UPGRADE_DB_NAME" -Atc \
  "SELECT count(*) FROM public.migrations WHERE migration IN (
    '2026_11_29_000033_create_organization_structure_masters',
    '2026_11_29_000034_create_platform_operator_grant_lifecycle',
    '2026_11_29_000035_secure_tenant_access_scope_mutations',
    '2026_11_29_000036_isolate_identity_control_functions',
    '2026_11_29_000037_grant_agent_and_device_runtime_transition_columns',
    '2026_11_29_000038_repair_quality_inspection_review_state',
    '2026_11_29_000039_require_stored_statutory_source_document',
    '2026_11_29_000040_require_payroll_line_evidence_hash',
    '2026_11_29_000041_protect_payroll_run_line_evidence',
    '2026_11_29_000042_extend_resource_scope_types',
    '2026_11_30_000043_add_route_condition_evaluation_evidence',
    '2026_11_30_000044_create_initiative_condition_fulfillment',
    '2026_12_01_000045_create_regulatory_source_governance',
    '2026_12_05_000046_bind_inventory_movement_idempotency_to_payload',
    '2026_12_06_000047_create_regulatory_source_monitoring',
    '2026_12_06_000048_create_regulatory_legal_source_discovery_items',
    '2026_12_06_000049_add_legal_source_date_provenance'
  )")"
FINAL_LAST="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$UPGRADE_DB_NAME" -Atc \
  "SELECT migration FROM public.migrations ORDER BY batch DESC, migration DESC LIMIT 1")"
if [[ "$TRAIN_COUNT" != "17" || "$FINAL_LAST" != "2026_12_06_000049_add_legal_source_date_provenance" ]]; then
  echo "Upgrade migration history mismatch: train-count=$TRAIN_COUNT final=$FINAL_LAST." >&2
  exit 1
fi

echo "Export upgraded PostgreSQL schema and rerun exact inventory/RLS guard"
(
  cd "$REPO_ROOT/backend"
  APP_ENV=testing APP_KEY="$APP_KEY_VALUE" DB_CONNECTION=pgsql_migrator \
    DB_HOST="$PG_HOST" DB_PORT="$PG_PORT" DB_DATABASE="$UPGRADE_DB_NAME" \
    MIGRATION_DB_USERNAME="$MIGRATION_USER" MIGRATION_DB_PASSWORD="$MIGRATION_PASSWORD" \
    php artisan erp:database-catalog --schema=public --format=json --output="$CATALOG_FILE"
  php ../scripts/verify-postgresql-table-inventory.php "$CATALOG_FILE" ../docs/database/wp01-wp16-database-table-inventory-2026-12-01.csv
)

echo "Clone the upgraded database and verify independent rollback/reapply for migrations 000049, 000048, 000047 and 000046"
PGPASSWORD="$ADMIN_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d postgres \
  -v ON_ERROR_STOP=1 -c "DROP DATABASE IF EXISTS \"$ROLLBACK_DB_NAME\" WITH (FORCE)"
PGPASSWORD="$ADMIN_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d postgres \
  -v ON_ERROR_STOP=1 -c "CREATE DATABASE \"$ROLLBACK_DB_NAME\" OWNER \"$MIGRATION_USER\" TEMPLATE \"$UPGRADE_DB_NAME\""

REGULATORY_TABLES_SQL="SELECT count(*) FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname='public' AND c.relkind='r' AND c.relname IN (
  'regulatory_authorities','regulatory_instruments','regulatory_instrument_versions',
  'regulatory_source_verifications','regulatory_clauses','regulatory_instrument_relationships',
  'regulatory_applicability_profiles','regulatory_change_proposals','regulatory_proposal_impacts',
  'regulatory_review_decisions','regulatory_rule_activation_events','regulatory_obligations',
  'regulatory_obligation_occurrences','regulatory_transaction_rule_snapshots'
)"
MONITOR_TABLES_SQL="SELECT count(*) FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname='public' AND c.relkind='r' AND c.relname IN ('regulatory_source_monitors','regulatory_source_monitor_observations')"
MONITOR_FUNCTION_SQL="SELECT count(*) FROM pg_proc p JOIN pg_namespace n ON n.oid=p.pronamespace WHERE n.nspname='public' AND p.proname='regulatory_source_monitor_due_tenants'"
LEGAL_DISCOVERY_TABLE_SQL="SELECT count(*) FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname='public' AND c.relkind='r' AND c.relname='regulatory_legal_source_discovery_items'"
LEGAL_DISCOVERY_RLS_SQL="SELECT count(*) FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname='public' AND c.relkind='r' AND c.relname='regulatory_legal_source_discovery_items' AND c.relrowsecurity AND c.relforcerowsecurity"
LEGAL_DISCOVERY_POLICY_SQL="SELECT count(*) FROM pg_policies WHERE schemaname='public' AND tablename='regulatory_legal_source_discovery_items' AND policyname='tenant_isolation'"
LEGAL_DISCOVERY_TRIGGER_SQL="SELECT count(*) FROM pg_trigger t JOIN pg_class c ON c.oid=t.tgrelid JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname='public' AND c.relname='regulatory_legal_source_discovery_items' AND t.tgname='regulatory_legal_source_discovery_immutable' AND NOT t.tgisinternal"
SOURCE_DATE_COLUMNS_SQL="SELECT count(*) FROM information_schema.columns WHERE table_schema='public' AND table_name='regulatory_legal_source_discovery_items' AND column_name IN ('source_published_on','source_listed_on','source_listing_url','source_publication_reference')"
SOURCE_DATE_CONSTRAINTS_SQL="SELECT count(*) FROM pg_constraint WHERE conrelid='public.regulatory_legal_source_discovery_items'::regclass AND conname IN ('regulatory_legal_source_publication_pair_check','regulatory_legal_source_listing_pair_check')"
SOURCE_DATE_PRIVILEGES_SQL="SELECT count(DISTINCT privilege_type || ':' || column_name) FROM information_schema.column_privileges WHERE table_schema='public' AND table_name='regulatory_legal_source_discovery_items' AND grantee='app_runtime' AND privilege_type IN ('INSERT','SELECT') AND column_name IN ('source_published_on','source_listed_on','source_listing_url','source_publication_reference')"

(
  cd "$REPO_ROOT/backend"
  APP_ENV=testing APP_KEY="$APP_KEY_VALUE" APP_DEBUG=false \
    DB_CONNECTION=pgsql_migrator DB_HOST="$PG_HOST" DB_PORT="$PG_PORT" DB_DATABASE="$ROLLBACK_DB_NAME" \
    MIGRATION_DB_USERNAME="$MIGRATION_USER" MIGRATION_DB_PASSWORD="$MIGRATION_PASSWORD" \
    php artisan migrate:rollback --step=1 --force
)

ROLLBACK_DISCOVERY_TABLES="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$LEGAL_DISCOVERY_TABLE_SQL")"
ROLLBACK_DISCOVERY_RLS="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$LEGAL_DISCOVERY_RLS_SQL")"
ROLLBACK_DISCOVERY_POLICY="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$LEGAL_DISCOVERY_POLICY_SQL")"
ROLLBACK_DISCOVERY_TRIGGER="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$LEGAL_DISCOVERY_TRIGGER_SQL")"
ROLLBACK_SOURCE_DATE_COLUMNS="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$SOURCE_DATE_COLUMNS_SQL")"
ROLLBACK_SOURCE_DATE_CONSTRAINTS="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$SOURCE_DATE_CONSTRAINTS_SQL")"
ROLLBACK_SOURCE_DATE_PRIVILEGES="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$SOURCE_DATE_PRIVILEGES_SQL")"
ROLLBACK_049_ROW="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM public.migrations WHERE migration='2026_12_06_000049_add_legal_source_date_provenance'")"
ROLLBACK_048_ROW="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM public.migrations WHERE migration='2026_12_06_000048_create_regulatory_legal_source_discovery_items'")"
if [[ "$ROLLBACK_SOURCE_DATE_COLUMNS" != "0" || "$ROLLBACK_SOURCE_DATE_CONSTRAINTS" != "0" || "$ROLLBACK_SOURCE_DATE_PRIVILEGES" != "0" || "$ROLLBACK_049_ROW" != "0" || "$ROLLBACK_DISCOVERY_TABLES" != "1" || "$ROLLBACK_DISCOVERY_RLS" != "1" || "$ROLLBACK_DISCOVERY_POLICY" != "1" || "$ROLLBACK_DISCOVERY_TRIGGER" != "1" || "$ROLLBACK_048_ROW" != "1" ]]; then
  echo "Migration 000049 rollback mismatch: source-date columns=$ROLLBACK_SOURCE_DATE_COLUMNS constraints=$ROLLBACK_SOURCE_DATE_CONSTRAINTS app_runtime privileges=$ROLLBACK_SOURCE_DATE_PRIVILEGES history=$ROLLBACK_049_ROW." >&2
  exit 1
fi
echo "Migration 000049 rollback PASS; source-date columns, constraints and app_runtime column grants were removed, while the tenant RLS discovery table remains intact."

(
  cd "$REPO_ROOT/backend"
  APP_ENV=testing APP_KEY="$APP_KEY_VALUE" APP_DEBUG=false \
    DB_CONNECTION=pgsql_migrator DB_HOST="$PG_HOST" DB_PORT="$PG_PORT" DB_DATABASE="$ROLLBACK_DB_NAME" \
    MIGRATION_DB_USERNAME="$MIGRATION_USER" MIGRATION_DB_PASSWORD="$MIGRATION_PASSWORD" \
    php artisan migrate:rollback --step=1 --force
)

ROLLBACK_DISCOVERY_TABLES="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$LEGAL_DISCOVERY_TABLE_SQL")"
ROLLBACK_048_ROW="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM public.migrations WHERE migration='2026_12_06_000048_create_regulatory_legal_source_discovery_items'")"
RETAINED_MONITOR_TABLES="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$MONITOR_TABLES_SQL")"
RETAINED_MONITOR_FUNCTION="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$MONITOR_FUNCTION_SQL")"
RETAINED_047_ROW="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM public.migrations WHERE migration='2026_12_06_000047_create_regulatory_source_monitoring'")"
RETAINED_046_COLUMNS="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM information_schema.columns WHERE table_schema='public' AND table_name='inventory_transactions' AND column_name IN ('idempotency_payload_sha256','idempotency_payload_version')")"
RETAINED_046_CONSTRAINT="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM pg_constraint WHERE conname='inventory_transactions_idempotency_payload_check' AND conrelid='public.inventory_transactions'::regclass")"
RETAINED_046_ROW="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM public.migrations WHERE migration='2026_12_05_000046_bind_inventory_movement_idempotency_to_payload'")"
RETAINED_REGULATORY_TABLES="$(PGPASSWORD="$ADMIN_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d "$ROLLBACK_DB_NAME" -Atc "$REGULATORY_TABLES_SQL")"
if [[ "$ROLLBACK_DISCOVERY_TABLES" != "0" || "$ROLLBACK_048_ROW" != "0" || "$RETAINED_MONITOR_TABLES" != "2" || "$RETAINED_MONITOR_FUNCTION" != "1" || "$RETAINED_047_ROW" != "1" || "$RETAINED_046_COLUMNS" != "2" || "$RETAINED_046_CONSTRAINT" != "1" || "$RETAINED_046_ROW" != "1" || "$RETAINED_REGULATORY_TABLES" != "14" ]]; then
  echo "Migration 000048 rollback mismatch: discovery=$ROLLBACK_DISCOVERY_TABLES row=$ROLLBACK_048_ROW; retained monitor tables=$RETAINED_MONITOR_TABLES function=$RETAINED_MONITOR_FUNCTION row=$RETAINED_047_ROW; migration 000046 preservation columns=$RETAINED_046_COLUMNS constraint=$RETAINED_046_CONSTRAINT row=$RETAINED_046_ROW; regulatory=$RETAINED_REGULATORY_TABLES." >&2
  exit 1
fi

echo "Migration 000048 rollback PASS; migrations 000047/000046 and 14 regulatory governance tables are preserved."

(
  cd "$REPO_ROOT/backend"
  APP_ENV=testing APP_KEY="$APP_KEY_VALUE" APP_DEBUG=false \
    DB_CONNECTION=pgsql_migrator DB_HOST="$PG_HOST" DB_PORT="$PG_PORT" DB_DATABASE="$ROLLBACK_DB_NAME" \
    MIGRATION_DB_USERNAME="$MIGRATION_USER" MIGRATION_DB_PASSWORD="$MIGRATION_PASSWORD" \
    php artisan migrate:rollback --step=1 --force
)

ROLLBACK_MONITOR_TABLES="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$MONITOR_TABLES_SQL")"
ROLLBACK_MONITOR_FUNCTION="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$MONITOR_FUNCTION_SQL")"
ROLLBACK_047_ROW="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM public.migrations WHERE migration='2026_12_06_000047_create_regulatory_source_monitoring'")"
ROLLBACK_REGULATORY_TABLES="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$REGULATORY_TABLES_SQL")"
RETAINED_046_COLUMNS="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM information_schema.columns WHERE table_schema='public' AND table_name='inventory_transactions' AND column_name IN ('idempotency_payload_sha256','idempotency_payload_version')")"
RETAINED_046_CONSTRAINT="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM pg_constraint WHERE conname='inventory_transactions_idempotency_payload_check' AND conrelid='public.inventory_transactions'::regclass")"
RETAINED_046_ROW="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM public.migrations WHERE migration='2026_12_05_000046_bind_inventory_movement_idempotency_to_payload'")"
if [[ "$ROLLBACK_MONITOR_TABLES" != "0" || "$ROLLBACK_MONITOR_FUNCTION" != "0" || "$ROLLBACK_047_ROW" != "0" || "$ROLLBACK_REGULATORY_TABLES" != "14" || "$RETAINED_046_COLUMNS" != "2" || "$RETAINED_046_CONSTRAINT" != "1" || "$RETAINED_046_ROW" != "1" ]]; then
  echo "Migration 000047 rollback mismatch: monitors=$ROLLBACK_MONITOR_TABLES function=$ROLLBACK_MONITOR_FUNCTION row=$ROLLBACK_047_ROW; migration 000046 preservation columns=$RETAINED_046_COLUMNS constraint=$RETAINED_046_CONSTRAINT row=$RETAINED_046_ROW; regulatory=$ROLLBACK_REGULATORY_TABLES." >&2
  exit 1
fi

echo "Migration 000047 rollback PASS; migration 000046 payload controls and 14 regulatory governance tables are preserved."

(
  cd "$REPO_ROOT/backend"
  APP_ENV=testing APP_KEY="$APP_KEY_VALUE" APP_DEBUG=false \
    DB_CONNECTION=pgsql_migrator DB_HOST="$PG_HOST" DB_PORT="$PG_PORT" DB_DATABASE="$ROLLBACK_DB_NAME" \
    MIGRATION_DB_USERNAME="$MIGRATION_USER" MIGRATION_DB_PASSWORD="$MIGRATION_PASSWORD" \
    php artisan migrate:rollback --step=1 --force
)

ROLLBACK_046_COLUMNS="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM information_schema.columns WHERE table_schema='public' AND table_name='inventory_transactions' AND column_name IN ('idempotency_payload_sha256','idempotency_payload_version')")"
ROLLBACK_046_CONSTRAINT="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM pg_constraint WHERE conname='inventory_transactions_idempotency_payload_check' AND conrelid='public.inventory_transactions'::regclass")"
ROLLBACK_046_ROW="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM public.migrations WHERE migration='2026_12_05_000046_bind_inventory_movement_idempotency_to_payload'")"
ROLLBACK_REGULATORY_AFTER_046="$(PGPASSWORD="$ADMIN_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d "$ROLLBACK_DB_NAME" -Atc "$REGULATORY_TABLES_SQL")"
if [[ "$ROLLBACK_046_COLUMNS" != "0" || "$ROLLBACK_046_CONSTRAINT" != "0" || "$ROLLBACK_046_ROW" != "0" || "$ROLLBACK_REGULATORY_AFTER_046" != "14" ]]; then
  echo "Migration 000046 rollback mismatch: columns=$ROLLBACK_046_COLUMNS constraint=$ROLLBACK_046_CONSTRAINT row=$ROLLBACK_046_ROW regulatory=$ROLLBACK_REGULATORY_AFTER_046." >&2
  exit 1
fi

echo "Migration 000046 payload rollback PASS; the 14 WP-02 regulatory governance tables remain intact."

(
  cd "$REPO_ROOT/backend"
  APP_ENV=testing APP_KEY="$APP_KEY_VALUE" APP_DEBUG=false \
    DB_CONNECTION=pgsql_migrator DB_HOST="$PG_HOST" DB_PORT="$PG_PORT" DB_DATABASE="$ROLLBACK_DB_NAME" \
    MIGRATION_DB_USERNAME="$MIGRATION_USER" MIGRATION_DB_PASSWORD="$MIGRATION_PASSWORD" \
    php artisan migrate --force
)

ROLLFORWARD_COLUMNS="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM information_schema.columns WHERE table_schema='public' AND table_name='inventory_transactions' AND column_name IN ('idempotency_payload_sha256','idempotency_payload_version')")"
ROLLFORWARD_CONSTRAINT="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM pg_constraint WHERE conname='inventory_transactions_idempotency_payload_check' AND conrelid='public.inventory_transactions'::regclass")"
ROLLFORWARD_046_ROW="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM public.migrations WHERE migration='2026_12_05_000046_bind_inventory_movement_idempotency_to_payload'")"
ROLLFORWARD_MONITOR_TABLES="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$MONITOR_TABLES_SQL")"
ROLLFORWARD_MONITOR_FUNCTION="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$MONITOR_FUNCTION_SQL")"
ROLLFORWARD_047_ROW="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM public.migrations WHERE migration='2026_12_06_000047_create_regulatory_source_monitoring'")"
ROLLFORWARD_DISCOVERY_TABLES="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$LEGAL_DISCOVERY_TABLE_SQL")"
ROLLFORWARD_DISCOVERY_RLS="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$LEGAL_DISCOVERY_RLS_SQL")"
ROLLFORWARD_DISCOVERY_POLICY="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$LEGAL_DISCOVERY_POLICY_SQL")"
ROLLFORWARD_DISCOVERY_TRIGGER="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$LEGAL_DISCOVERY_TRIGGER_SQL")"
ROLLFORWARD_048_ROW="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM public.migrations WHERE migration='2026_12_06_000048_create_regulatory_legal_source_discovery_items'")"
ROLLFORWARD_SOURCE_DATE_COLUMNS="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$SOURCE_DATE_COLUMNS_SQL")"
ROLLFORWARD_SOURCE_DATE_CONSTRAINTS="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$SOURCE_DATE_CONSTRAINTS_SQL")"
ROLLFORWARD_SOURCE_DATE_PRIVILEGES="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$SOURCE_DATE_PRIVILEGES_SQL")"
ROLLFORWARD_049_ROW="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM public.migrations WHERE migration='2026_12_06_000049_add_legal_source_date_provenance'")"
ROLLFORWARD_REGULATORY_TABLES="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc "$REGULATORY_TABLES_SQL")"
if [[ "$ROLLFORWARD_COLUMNS" != "2" || "$ROLLFORWARD_CONSTRAINT" != "1" || "$ROLLFORWARD_046_ROW" != "1" || "$ROLLFORWARD_MONITOR_TABLES" != "2" || "$ROLLFORWARD_MONITOR_FUNCTION" != "1" || "$ROLLFORWARD_047_ROW" != "1" || "$ROLLFORWARD_DISCOVERY_TABLES" != "1" || "$ROLLFORWARD_DISCOVERY_RLS" != "1" || "$ROLLFORWARD_DISCOVERY_POLICY" != "1" || "$ROLLFORWARD_DISCOVERY_TRIGGER" != "1" || "$ROLLFORWARD_048_ROW" != "1" || "$ROLLFORWARD_SOURCE_DATE_COLUMNS" != "4" || "$ROLLFORWARD_SOURCE_DATE_CONSTRAINTS" != "2" || "$ROLLFORWARD_SOURCE_DATE_PRIVILEGES" != "8" || "$ROLLFORWARD_049_ROW" != "1" || "$ROLLFORWARD_REGULATORY_TABLES" != "14" ]]; then
  echo "Migration 000046/000047/000048/000049 reapply mismatch: payload columns=$ROLLFORWARD_COLUMNS constraint=$ROLLFORWARD_CONSTRAINT; monitor tables=$ROLLFORWARD_MONITOR_TABLES function=$ROLLFORWARD_MONITOR_FUNCTION; discovery table=$ROLLFORWARD_DISCOVERY_TABLES RLS=$ROLLFORWARD_DISCOVERY_RLS policy=$ROLLFORWARD_DISCOVERY_POLICY immutable-trigger=$ROLLFORWARD_DISCOVERY_TRIGGER; source-date columns=$ROLLFORWARD_SOURCE_DATE_COLUMNS constraints=$ROLLFORWARD_SOURCE_DATE_CONSTRAINTS grants=$ROLLFORWARD_SOURCE_DATE_PRIVILEGES; history 046=$ROLLFORWARD_046_ROW 047=$ROLLFORWARD_047_ROW 048=$ROLLFORWARD_048_ROW 049=$ROLLFORWARD_049_ROW; regulatory=$ROLLFORWARD_REGULATORY_TABLES." >&2
  exit 1
fi

echo "PostgreSQL upgrade rehearsal PASS: baseline -> 17 ordered migrations; 000049 source-date provenance, 000048 discovery, 000047 source-monitoring and 000046 inventory-payload rollback/reapply PASS; source-date columns/constraints/grants restored; tenant discovery RLS/policy/immutability preserved; 14 WP-02 regulatory foundations and 157-table forced-RLS inventory pass."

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
    '2026_12_01_000045_create_regulatory_source_governance'
  )")"
FINAL_LAST="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$UPGRADE_DB_NAME" -Atc \
  "SELECT migration FROM public.migrations ORDER BY batch DESC, migration DESC LIMIT 1")"
if [[ "$TRAIN_COUNT" != "13" || "$FINAL_LAST" != "2026_12_01_000045_create_regulatory_source_governance" ]]; then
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

echo "Create an isolated clone to prove the newest migration rolls back and reapplies cleanly"
PGPASSWORD="$ADMIN_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d postgres \
  -v ON_ERROR_STOP=1 -c "DROP DATABASE IF EXISTS \"$ROLLBACK_DB_NAME\" WITH (FORCE)"
PGPASSWORD="$ADMIN_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d postgres \
  -v ON_ERROR_STOP=1 -c "CREATE DATABASE \"$ROLLBACK_DB_NAME\" OWNER \"$MIGRATION_USER\" TEMPLATE \"$UPGRADE_DB_NAME\""

(
  cd "$REPO_ROOT/backend"
  APP_ENV=testing APP_KEY="$APP_KEY_VALUE" APP_DEBUG=false \
    DB_CONNECTION=pgsql_migrator DB_HOST="$PG_HOST" DB_PORT="$PG_PORT" DB_DATABASE="$ROLLBACK_DB_NAME" \
    MIGRATION_DB_USERNAME="$MIGRATION_USER" MIGRATION_DB_PASSWORD="$MIGRATION_PASSWORD" \
    php artisan migrate:rollback --step=1 --force
)

ROLLBACK_TABLES="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname='public' AND c.relkind='r' AND c.relname IN (
    'regulatory_authorities','regulatory_instruments','regulatory_instrument_versions',
    'regulatory_source_verifications','regulatory_clauses','regulatory_instrument_relationships',
    'regulatory_applicability_profiles','regulatory_change_proposals','regulatory_proposal_impacts',
    'regulatory_review_decisions','regulatory_rule_activation_events','regulatory_obligations',
    'regulatory_obligation_occurrences','regulatory_transaction_rule_snapshots'
  )")"
if [[ "$ROLLBACK_TABLES" != "0" ]]; then
  echo "Migration rollback left $ROLLBACK_TABLES WP-02 regulatory tables behind." >&2
  exit 1
fi

(
  cd "$REPO_ROOT/backend"
  APP_ENV=testing APP_KEY="$APP_KEY_VALUE" APP_DEBUG=false \
    DB_CONNECTION=pgsql_migrator DB_HOST="$PG_HOST" DB_PORT="$PG_PORT" DB_DATABASE="$ROLLBACK_DB_NAME" \
    MIGRATION_DB_USERNAME="$MIGRATION_USER" MIGRATION_DB_PASSWORD="$MIGRATION_PASSWORD" \
    php artisan migrate --force
)

ROLLFORWARD_TABLES="$(PGPASSWORD="$MIGRATION_PASSWORD" psql -h "$PG_HOST" -p "$PG_PORT" -U "$MIGRATION_USER" -d "$ROLLBACK_DB_NAME" -Atc \
  "SELECT count(*) FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname='public' AND c.relkind='r' AND c.relname IN (
    'regulatory_authorities','regulatory_instruments','regulatory_instrument_versions',
    'regulatory_source_verifications','regulatory_clauses','regulatory_instrument_relationships',
    'regulatory_applicability_profiles','regulatory_change_proposals','regulatory_proposal_impacts',
    'regulatory_review_decisions','regulatory_rule_activation_events','regulatory_obligations',
    'regulatory_obligation_occurrences','regulatory_transaction_rule_snapshots'
  )")"
if [[ "$ROLLFORWARD_TABLES" != "14" ]]; then
  echo "Migration reapply created $ROLLFORWARD_TABLES WP-02 regulatory tables; expected 14." >&2
  exit 1
fi

echo "PostgreSQL upgrade rehearsal PASS: baseline -> 13 ordered migrations; migration 000045 rollback and reapply PASS; inventory and forced-RLS guard PASS."

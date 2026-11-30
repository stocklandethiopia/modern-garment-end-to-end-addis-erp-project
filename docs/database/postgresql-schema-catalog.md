# PostgreSQL schema and relationship catalog

**Work package:** WP-01 / CAP-004 schema-evidence foundation  
**Runtime source of truth:** the migrated PostgreSQL database used by the canonical Laravel application  
**Catalog format:** versioned JSON (format_version: 1.0.0)

## Purpose

The catalog exporter reads PostgreSQL system catalogs and emits a reproducible description of the schema that actually exists at the selected database revision. It does not read or export business records.

The catalog includes:

- Schema, database, PostgreSQL version, generation time and the role used to read metadata.
- Physical and partitioned tables, table ownership and comments.
- Ordered columns, PostgreSQL types, nullability, defaults, identity/generated properties and column comments.
- Primary-key, foreign-key, unique, check and exclusion constraint definitions, including validation and deferral state.
- Ordered foreign-key column pairs with source and target schema/table/column, update/delete actions and deferral semantics.
- Index definitions.
- Row-level security enabled/forced state, policy roles, commands, USING and WITH CHECK expressions.
- Table privileges visible to the catalog reader, including grantee, privilege and grantability.
- Summary counts to support exact-run comparison and audit.

## Run

From the backend directory, after the approved migrations have run, invoke:

    DB_CONNECTION=pgsql_migrator php artisan erp:database-catalog --schema=public --format=json --output=/secure/path/postgresql-schema-catalog.json

The schema option accepts only a simple PostgreSQL identifier and rejects system schemas. Values are bound as query parameters; schema text is never concatenated into SQL. The optional output path is created exclusively (an existing file is never overwritten), and incomplete writes are removed. Without --output, the JSON is written to standard output. The command is CLI-only and has no HTTP route.

In CI, the export is generated after the PostgreSQL 18 migration step and published as postgresql-schema-catalog-<exact-commit-sha>. The file is metadata-only; no row contents, credentials, connection strings or secrets are included.

## Interpretation and limits

1. This is an observed schema catalogue, not a claim that all approved WP requirements are implemented.
2. A table name or foreign key does not prove a requirement's workflow, business meaning, acceptance scenario, authorization boundary or end-to-end behaviour.
3. The catalog records actual RLS flags, policies and visible privileges; it does not independently certify every policy's correctness or every authorization path. PostgreSQL RLS tests and domain acceptance tests remain mandatory.
4. No WP ownership is guessed from table names or migration filenames. Requirement-to-WP ownership must be traced to the approved R3/GAR source, work-package task and implementation evidence separately.
5. Approved capabilities that do not yet have tables are kept in a separate planned-build register. This exporter must never invent future tables or columns to make the catalog appear complete.
6. A CI export describes the clean, migrated PostgreSQL 18 schema at that exact commit. It is not a production database snapshot and does not mean a production database or Prophecy has been connected.

## Security and operational use

Use a read-only catalog connection where one is available. CI invokes the exporter with the controlled migration-role connection only because that isolated test database has just been built by migrations. Do not expose this command as an application endpoint, do not grant the runtime application role migration privileges, and do not upload a catalog containing production-only schema comments or identifiers to a third party without a separate data-governance review.

For analytics, PostgreSQL remains the transactional source of truth. A future Prophecy connection should be read-only and preferably use a replica or governed metadata extract; this artifact alone is not a live Prophecy database connection.

## Next CAP-004 work

This first implementation establishes a machine-generated baseline for schema evidence. Continue requirement-level traceability across all preserved 128 R3 records and 120 legacy GAR records: each requirement must point to its approved task, actual migration/table/columns, service/API, Angular workflow, events/workers, automated tests, evidence and operational runbook. Missing capabilities must become implementation tasks; do not infer completeness from this schema file.


## Verified PostgreSQL 18 baseline — 29 November 2026

PR #38 exact source head `a2a4eb1cf6390cca98488bba40ac31154bf411b6` passed ERP CI run #46253753400 and combined WP-00–WP-16 verification run #46253753403. The combined workflow's catalog artifact is built from GitHub's pull-request merge candidate `ad816309b30f2ec05e3adbb3f69dde70b458d4e7`.

Observed migrated test-database inventory:

| Measure | Observed result |
|---|---:|
| PostgreSQL version | 18.7 |
| Tables | 134 |
| Columns | 1,943 |
| Constraints | 2,595 |
| Indexes | 509 |
| Foreign-key relationships | 456 |
| Tables with RLS enabled | 130 |
| Tables with RLS forced | 130 |
| Tables without forced RLS | 4 |

The exact non-forced list is emitted in `summary.tables_without_forced_rls` and is asserted by the PostgreSQL integration test. Current entries:

| Table | Current scope classification | Security disposition |
|---|---|---|
| `migrations` | Laravel migration-history metadata | Platform metadata; contains no tenant business records. |
| `users` | Global user identity (authentication root) | Review required: validate all profile and identity access against the authenticated principal and active tenant membership. |
| `password_reset_tokens` | Global email-keyed account recovery | Review required: confirm runtime grants, hashed/expiring token handling, rate limits and recovery endpoint exposure. |
| `personal_access_tokens` | Global Sanctum token lookup and lifecycle | Review required: confirm owner binding, ability/expiry/revocation enforcement and access before tenant context is established. |

These are **observed non-RLS tables, not blanket approved exemptions**. The three identity/authentication tables are global in the current application model and are resolved before or outside some tenant-scoped requests; the dedicated register records the controls still needing assessment. Tenant-owned business tables must continue to have both RLS enabled and forced. The integration test requires this exact four-table list so a new unprotected table fails until the exception register and tests are deliberately reviewed.

The catalog is from an isolated CI database migrated at the exact pull-request merge candidate. It is not a live/production database snapshot.


## Observed PostgreSQL 18 catalog — CAP-036 exact PR head (1 December 2026)

The PostgreSQL 18 catalog was exported by ERP CI #46527545939 and combined WP verification #46527546081 from the exact PR #59 head `b12ba51a522df26a00b2a8bda70b1b5da83eba6a`. Inventory validator and forced-RLS checks passed against `docs/database/wp01-wp16-database-table-inventory-2026-12-01.csv`.

| Measure | Observed result |
|---|---:|
| PostgreSQL version | 18.x (CI image `postgres:18`) |
| Tables | 154 |
| Columns | 2,252 |
| Constraints | 3,083 |
| Indexes | 594 |
| Foreign-key relationships | 553 |
| Tables with RLS enabled | 150 |
| Tables with RLS forced | 150 |
| Tables without forced RLS | 4 |

The four global/framework review boundaries remain `migrations`, `users`, `password_reset_tokens` and `personal_access_tokens`. Every new regulatory table and both WP-04 conditional-approval tables are tenant-scoped and RLS-enabled/forced. The CI inventory validator passed; PostgreSQL 18 upgrade from 000032 to 000045 applied 13 ordered migrations, and migration 000045 rollback/reapply passed on its isolated clone.

Artifact receipts: PostgreSQL schema catalog `15430925914`; combined WP candidate `15430163394`. This is an isolated CI database candidate schema, not a production/live-database snapshot. It does not accept any REG requirement or authorize legal interpretation, statutory activation, payroll execution, filing or payment.

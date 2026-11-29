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

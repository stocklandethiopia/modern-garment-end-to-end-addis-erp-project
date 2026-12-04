# CAP-017 — WP-07 inventory idempotency correction

**Date:** 5 December 2026  
**Finding:** FND-INV-001 / FND-INV-002  
**Work package:** WP-07 — sourcing, procurement and material traceability  
**Canonical base reviewed:** `delivery/autonomous-wp-01-16` at `41848d3d81ab997c725fe4a581eee7cea1ebdf36`  
**Integrated delivery SHA:** `072cabc0e5bbc6354c219963ceeb95c55d46e4d1`  
**Work branch:** `work/wp07-cap017-inventory-payload-idempotency-2026-12-05`  
**Disposition:** merged into canonical delivery by PR #67.

## Source finding

At the canonical base, `InventoryLedgerService::postMovement()` returned an existing `inventory_transactions` row for a tenant/idempotency-key match without comparing the incoming command. A reused key could therefore resolve to a movement with a different type, lot/roll/trim, source/destination, quantity/UOM or source record. The existing material-lot row lock did not serialize same-key requests that targeted different lots.

The same service's quantity parser threw `RuntimeException` from the inventory namespace without importing the global exception class. Invalid decimal input therefore did not follow the expected Laravel validation response path.

## Implementation

- Added migration `2026_12_05_000046_bind_inventory_movement_idempotency_to_payload.php` with canonical payload SHA-256 and fingerprint version columns. Historical rows remain unchanged as version 0.
- Canonicalized identifiers, movement type, quantity precision, UOM, source references, reason and explicit occurrence time before persisting/hashing the command.
- Added a transaction-scoped PostgreSQL advisory lock for each tenant/idempotency-key pair, including competing requests that reference different lots.
- Exact version-1 hash match returns the original immutable movement. Changed payloads and pre-migration keys without a verified fingerprint fail closed with HTTP 409; clients use a new key for a new movement.
- Changed malformed quantity parsing to a field-level Laravel validation error.
- Added PostgreSQL feature tests for normalized identical retries, changed-quantity conflicts and legacy-key fail-closed behavior.
- Preserved the sourcing receipt caller's enclosing transaction, the append-only movement trigger and existing forced-RLS/runtime grants.

## Engineering proof required

- Migration static integrity for migration 000046.
- Exact-head Laravel/PHP 8.5 + PostgreSQL 18 test suite, including `TenantIsolationTest`.
- ERP CI and combined WP verification on the exact PR head where enabled.
- Verify historical rows default to version 0 and new service-created movements use version 1.
- Verify the destination delivery SHA independently after any integration; never transfer a PASS between SHAs.

## Exact-head verification and integration

- PR #67 final source head: `77c6569096d74cf187bfe32daf81b7d952119a33`.
- ERP CI run #47430733813: PASS.
- Combined WP-00–WP-16 run #47430733825: PASS, including Angular, WP-00/WP-01 source verification, Laravel/PostgreSQL/Redis, schema catalog, forced RLS and combined candidate assembly.
- Migration static integrity run #47430733846: PASS.
- PostgreSQL upgrade rehearsal passed the 14 ordered migrations through 000046, rollback of 000046 and reapplication; the 14 regulatory tables from 000045 remained intact.
- The exact schema catalog verified 154 tables, 2,254 columns, 3,085 constraints, 594 indexes, 553 foreign-key relationships and 150 forced-RLS tenant tables.
- PR #67 merged into delivery at destination SHA `072cabc0e5bbc6354c219963ceeb95c55d46e4d1`.

## Remaining package scope

This correction does not claim WP-07 completion. Supplier qualification, RFQ/quotation/award, PO amendment, receipts/inspection and supplier return workflows, distinct fabric/trim/chemical/packaging custody chains, lot/roll/shade/batch genealogy, UOM conversions, accepted-only issue, SDS/expiry holds, shortage/over-issue and concurrency controls, controlled reversal/compensation, finance valuation and procurement-to-production reconciliation remain in existing WP-07 scope.

# WP-12 — warehouse, distribution, retail and channel commerce source map

**Disposition:** finished-goods, reservation and fulfilment foundations exist. Customer-order header and line creation is transactionally atomic in canonical Laravel source; full multi-warehouse WMS, POS, retail, wholesale, e-commerce and reverse logistics remain to be built.

## Canonical source paths
- `backend/app/Http/Controllers/Distribution/FinishedGoodsController.php`
- `backend/app/Services/Distribution/FinishedGoodsService.php`
- `backend/app/Services/Inventory/InventoryLedgerService.php`
- Regression test: `backend/tests/Feature/CustomerOrderAtomicityTest.php`
- Migrations: `2026_11_26_000018_create_distribution_order_fulfilment.php`, `000023_create_finished_goods_inventory_and_reservations.php`, `000024_add_finished_goods_location_and_append_only_controls.php`.
- Specification: `docs/distribution/wms-order-management-channel-commerce.md`.

## Collected source/artifacts
- Local app source: `source-intake/.../source/src/server.mjs`, `src/modules/enterprise.mjs`, `src/db.mjs`, `src/migrations/002_enterprise.sql`, `public/app.js`, `docs/modules/INVENTORY.md`, `POS.md`, `WHOLESALE_CUSTOMERS.md`, and templates under `source/templates/`.
- X POS reference: only six MIT-licensed selected source files and their test/manifest/licence evidence. See `source-intake/.../source/reference-sources/OPEN_SOURCE_REFERENCE_KIT/`. This is not a full POS application.

## Corrective action — CAP-018 / customer-order atomicity
`FinishedGoodsService::createCustomerOrder()` now creates the order header and all submitted lines within one retriable Laravel database transaction. A failed line insert rolls back the header and every prior line, preventing incomplete DRAFT orders. `CustomerOrderAtomicityTest` exercises a successful multi-line order and a deliberate second-line database failure under PostgreSQL tenant RLS. Exact-head integration proof is recorded in PR #68.

## Remaining build / verification
Build location/bin topology, receiving/putaway/pick/pack/ship, cycle count, reservation/ATP, lot/serial/roll custody, order allocation, transfer/dispatch, transporter/3PL, retail POS, wholesale account orders, D2C/e-commerce connectors, returns/reverse logistics, offline sale intents and reconciliation. Preserve server-authoritative pricing, payload-aware idempotency, exact control totals, stage/release gates and immutable paired stock movements. Validate all workflows with tenant isolation, concurrency and WMS/finance reconciliation.

## Current integrated baseline — 30 November 2026

**Authoritative cross-WP reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`. This dated record supersedes older task-count, candidate-PR and branch-status statements earlier in this map without deleting historical evidence.

- Existing task inventory for this package: **8** PROD-WP task IDs; checked complete in the execution plan: **0**; remaining open there: **8**.
- Current package disposition: Finished-goods, reservation, order/dispatch foundations exist; complete multi-location WMS, DC/branch, POS, retail, wholesale, D2C/e-commerce, returns and reverse logistics remain open.
- Canonical integration branch: `delivery/autonomous-wp-01-16`; current audited head at this snapshot: `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.


## 6 December 2026 — customer-account identity and resource boundary increment

The candidate branch now establishes an explicit tenant-owned customer master rather than relying on order free-text alone:

- Database migration 2026_12_06_000047_create_customer_account_registry.php creates customer_accounts, customer_account_contacts, and customer_account_addresses. Each table is tenant-owned, has forced RLS bound to app.current_tenant_id, tenant-leading keys/foreign keys, and no runtime DELETE privilege.
- Existing customer_orders rows are backfilled to tenant-local legacy customer accounts using tenant + external reference + normalized customer snapshot. Historical customer_name_snapshot remains preserved, and the new customer_account_id is required for every order.
- Migration 2026_12_06_000048_add_customer_resource_scope.php adds the CUSTOMER resource scope. Scope grants resolve only to an ACTIVE account owned by the current tenant; cross-tenant and inactive customer targets are rejected.
- Backend source: CustomerAccountController.php, CustomerAccountService.php, FinishedGoodsController.php, FinishedGoodsService.php, ScopedAccessService.php, and the explicit distribution routes in backend/routes/domain-api.php.
- Order creation now requires an active tenant-owned customer account and snapshots the display name from that account. Credit review/exception, order confirmation, reservation, and dispatch resolve the tenant-owned order/customer and assert entity, channel, customer and warehouse scopes before their business operation.
- Regression coverage: CustomerAccountBoundaryTest.php, CustomerOrderAtomicityTest.php, ScopedAccessMutationSecurityTest.php, and DomainRlsSecurityTest.php. The scoped wholesale test covers exact entity + customer + WHOLESALE channel grants and rejects a foreign-tenant customer scope.

**Scope status:** this closes one real customer-identity and order-boundary increment; it does not complete WP-12. Customer hierarchy, approved account/channel terms, full credit exposure/AR integration, DC/branch WMS, allocation/ATP breadth, picking/packing, carrier and proof-of-delivery, retail POS, wholesale/reseller lifecycle, D2C/marketplace, and returns/reverse logistics remain in the existing task inventory. No task ID, R3 identity or acceptance state is changed by this source-map note.

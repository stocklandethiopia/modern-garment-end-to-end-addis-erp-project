# CAP-018 — WP-12 customer-order atomicity correction

**Date:** 5 December 2026  
**Finding:** FND-ORD-001  
**Work package:** WP-12 — warehouse, distribution, retail and channel commerce  
**Canonical base:** `delivery/autonomous-wp-01-16` at `072cabc0e5bbc6354c219963ceeb95c55d46e4d1`  
**Work branch:** `work/wp12-cap018-customer-order-atomicity-2026-12-05`

## Source finding

At the canonical base, `FinishedGoodsService::createCustomerOrder()` inserted the customer-order header and then each line without an enclosing transaction. A database failure on a later line could leave a visible DRAFT header and earlier lines despite the command failing. This violates the all-or-nothing business command boundary.

## Implementation

- Wrapped order header and all order-line inserts in one retriable Laravel `DB::transaction(..., 3)`.
- Kept the existing request validation, tenant/entity/channel authorization boundary, table structure, database constraints and order lifecycle unchanged.
- Added a PostgreSQL feature test for a valid multi-line order.
- Added a failure-injection test in which line 2 exceeds the database's `varchar(400)` description limit after the header and line 1 are inserted. The test asserts both header and lines are absent after rollback and that the outer tenant-context transaction remains usable.

## Verification required

Run the exact PR head through ERP CI, PostgreSQL feature suite and combined WP verification. Verify the deliberately failed command leaves no order header or line and the successful command persists all lines. No verification PASS is claimed until the GitHub jobs complete for the exact head SHA.

## Remaining WP-12 scope

This is a P0 transaction correction, not WP-12 completion. Full WMS location/bin operations, receiving/putaway/picking/packing/dispatch, ATP/reservation and allocation, customer/channel master data, pricing/tax/discount integrity, shipments/carrier/3PL, retail/POS, wholesale, reseller, D2C/e-commerce, offline sale reconciliation, returns/reverse logistics and finance/stock reconciliation remain in the approved package scope.

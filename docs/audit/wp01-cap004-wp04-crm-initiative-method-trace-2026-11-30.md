# WP-01 CAP-004 method-level trace — WP-04 CRM, initiative and merchandising

**Trace date:** 30 November 2026  
**Source baseline:** immutable WP-01 R3 archive SHA-256 `44f69b36d6ed389633d4e305dacfa825fbdffb99d78cc903e3f050761811a6e7`  
**Target requirements:** CRM-001–005 and INI-001–005 (10 records).  
**Disposition:** source and test candidates inspected; every CRM/INI acceptance state remains NOT_VERIFIED.

## 1. CRM — customer, buyer, supplier, reseller and service-party lifecycle

| R3 ID | Existing source candidate | Missing / unverified acceptance |
|---|---|---|
| CRM-001 | `SourcingService::createSupplier/approveSupplier` and supplier_accounts support a limited supplier profile and approval; sourcing event/quote/PO APIs exist. Finished-goods orders retain a customer identity. | No universal customer-neutral Party/PartyRole master for buyer, wholesaler, retailer, reseller, consumer, agent, subcontractor and service-provider types. No universal contact/address/account/contract lifecycle or role assignment. |
| CRM-002 | Supplier accounts, legal entities, tenant sites, sourcing and shipment entities supply fragments of legal identity and operational address. Assortment-account-terms stores wholesale/reseller terms as a separate domain object. | Party hierarchy, TIN/licence evidence, bill-to/ship-to addresses, territories, brands, channels and account terms are not unified in a complete master with restricted changes and UI. |
| CRM-003 | Supplier onboarding starts in REVIEW_REQUIRED; supplier type and quality/due-diligence states are modeled; approveSupplier requires evidence. | Full due diligence, conflict-of-interest declaration, sanctions/blacklist checks where applicable, periodic refresh, risk scoring, suspension and requalification evidence are not implemented/proven across all supplier/partner classes. |
| CRM-004 | Supplier sourcing events and quotes; initiative/buyer brief workflow; product development begins from accepted brief; quotation/request workflows are partial across merchandising/sourcing. | Complete buyer briefs, RFQ/quotation history, sample requests, correspondence, claims, service cases and customer/supplier communication timeline are not unified or end-to-end tested. |
| CRM-005 | Supplier account approval, purchase-order decisions, contract/entitlement evidence in related domains and tenant audit/event primitives are candidates. | Restricted approval workflow and immutable history for party-role changes, contracts, supplier bank-detail changes and compliance documents are not a complete tested CRM lifecycle. No CRM UI was found. |

**Exact source candidates**
- `backend/app/Http/Controllers/Sourcing/SourcingController.php` (blob `b499ca83e0c6ebee1e6a1a560f5ce3ff71d70aa6`): `storeSupplier`, `approveSupplier`, `storePurchaseOrder`, `submitPurchaseOrder`, `decidePurchaseOrder`, `markPurchaseOrderSent`, `recordGoodsReceipt`, `materializeReceiptLine`.
- `backend/app/Services/Sourcing/SourcingService.php` (blob `61a2839cd04d09d264f3933df12591117d988f50`): `createSupplier`, `approveSupplier`, `createPurchaseOrder`, `submitPurchaseOrder`, `decidePurchaseOrder`, `markPurchaseOrderSent`, `recordGoodsReceipt`, `materializeInspectedReceiptLine`.
- Migration `2026_11_26_000015_create_sourcing_material_traceability.php` (blob `9351f57504ef9e1d65462c4ca6973a8f080f13c4`) creates supplier_accounts, sourcing_events, supplier_quotes, purchase_orders/lines, goods_receipts/lines, material_lots, fabric_rolls, trim_lots and inventory_transactions. The current supplier account types are production/material/service supplier categories; this is not a generic party/account master.
- Migration `2026_11_22_000011_create_assortment_account_terms.php` provides independently approved account terms for assortment planning; it is not a complete customer/retailer/wholesaler entity master.
- No dedicated CRM/party/customer/supplier frontend feature family or CRM-specific API routes were found.

No dedicated CRM source test suite was found in the backend tests list; the sourcing service has candidate workflow endpoints, but the current suite does not provide full AT-CRM-001–005 evidence. No CRM requirement is accepted by this trace.

## 2. INI — initiative, market evidence, brand, range and assortment planning

| R3 ID | Existing source and verified test candidates | Missing / unverified acceptance |
|---|---|---|
| INI-001 | `InitiativeController` create/index/show/submit/advanceToAssessment/decide; insight-source and market-insight controllers; evidence sufficiency and source event replay protection. Initiative trigger can originate from business opportunities and source-backed market insight. | Full inbound trigger integration from own retail POS, store sell-through, customer feedback, returns/fit/quality feedback and replenishment is not demonstrated. No test proves all trigger origins produce a complete source-to-initiative journey. |
| INI-002 | `MerchandisingPlanningController` brand and brand strategy/version, season, collection/version, range plan and assortment plan flows. Independent brand strategy and collection-version approvals are tested. | Full target segment/customer hierarchy, portfolio-level positioning, capsule/family decisions, and cross-channel/customer segment acceptance need expansion. |
| INI-003 | Initiative evidence sufficiency, evidence policies and merchandising dashboard; OTB scenario calculations and demand adjustments provide commercial planning primitives. | A complete initiative scoring model with explainable strategic fit, differentiation, margin/demand assumptions, development effort, supply risk, factory capacity, cash and sustainability impact is not yet proven. |
| INI-004 | Initiative lifecycle includes submission, evidence-gated screening/assessment and recorded decision; brand/collection versions require independent approval before downstream range freeze. | Full explore/concept/prototype/range-review/launch/hold/redesign/retire state machine with rationale, hold/reopen, supersession and evidence completeness across all stages remains incomplete. |
| INI-005 | Range plans, assortment plans, wholesale/reseller account terms, price lists and promotions are implemented as source candidates; range and assortment reads are tenant scoped and include brand/market scoped authorization. | Range planning by all channels, region, store cluster and customer segment, plus core/seasonal/fashion-risk/made-to-order policy and live allocation/replenishment feedback are not proven as a complete business journey. |

**Exact source candidates**
- `backend/app/Http/Controllers/Merchandising/InitiativeController.php` (blob `da871f530c5aed6fe33765f84d438ba97932ac85`): `index`, `show`, `store`, `submit`, `advanceToAssessment`, `decide`.
- `backend/app/Http/Controllers/Merchandising/InsightSourceController.php` (blob `cb059b1a4c0db1aa83bee8dd6c0b330a2ff96360`): `index`, `store`; `MarketInsightController` supports tenant-scoped source-backed insights.
- `backend/app/Services/Merchandising/EvidencePolicyService.php` (blob `059a617838d58bb248d54b2fc208169d40e5c90f`): policy index/create/submit/decide, stage coverage and audit.
- `backend/app/Http/Controllers/Merchandising/MerchandisingPlanningController.php` (blob `66fd3a938eeae0a89a4356cb576611b2c0e2dce8`): brands/strategy approval, seasons, collections/version approval, range plans/lines/freeze, assortment plans/lines and audit.
- `backend/app/Http/Controllers/Merchandising/DemandPlanningController.php` (blob `b6a04d7138fcb11ec2062f472acd49a9bd66ca15`): forecast runs, publication, adjustment creation/approval.
- `backend/app/Http/Controllers/Merchandising/OtbPlanningController.php` (blob `e985644ea3b711d42bee3db4d29779271f381c60`): policy create/activate, period, scenario simulation/approval and decimal calculation.
- `backend/app/Http/Controllers/Merchandising/CommercialPricingController.php` (blob `fa2683cb5ad69274302d5ab4f99d6144e2c5fd39`): price lists/lines/publish, promotions/eligibility/approval and decimal-safe pricing.
- Migrations: 000004 initiative/market insight (forced RLS, provenance/confidence checks); 000005 brand/range/assortment (forced RLS, version and data constraints); 000008 evidence policy; 000011 assortment account terms; 000015 sourcing/material traceability.

**Exact test candidates**
- `InitiativeWorkflowTest`: evidence-gated initiative screening/assessment; tenant isolation; non-admin cannot decide; evidence sufficiency and distinct source requirement; event replay deduplication; forced RLS/immutable history; source provenance append-only; confidence range constraints.
- `BrandRangeWorkflowTest`: independently approved brand strategy and immutable versions; collection approval unlocks range freeze/channel assortment; merchandising masters and history tenant-scoped; range/assortment read workflows; scoped administrator cannot freeze without brand/market grants; own retail assortment simulation-only pending legal proof; wholesale/reseller account terms independently versioned; approved range lines require accepted brief before style development; tenant/brand/market scope enforcement.
- `DemandOtbPricingWorkflowTest`: append-only forecast runs and independently approved adjustments; versioned OTB policy formula; valuation basis/effective policy validation; independent price list/promotion approval; unsafe/ambiguous values rejected.
- Angular: `features/merchandising/initiatives`, `market-insights`, `evidence-policy-workbench`, `planning-workbench`, `range-planning`, `merchandising-dashboard` and their service/spec files. No CRM/party, buyer-account, supplier relationship or customer-service workbench was found.

The component tests prove selected primitives and role-gated scenarios, not AT-INI-001–005 end-to-end acceptance. The customer feedback/sell-through trigger loop and CRM lifecycle remain unverified.

## 3. Build priorities

1. Build the universal Party/PartyRole, contacts/addresses, legal identity, TIN/licence and account hierarchy before duplicating new supplier/customer tables.
2. Add buyer/retailer/wholesale/reseller/consumer/agent/subcontractor roles and bill-to/ship-to/territory/brand/channel/account terms with tenant/entity/site scope.
3. Add contract and compliance document lifecycle, change-controlled bank-detail ownership, due diligence/COI/sanctions/periodic review and restricted approvals.
4. Connect POS/returns/store/wholesale and fit/quality feedback to market insights and initiative/range decisions, with source provenance and privacy controls.
5. Complete explainable portfolio scoring and full stage gate with immutable decisions/evidence; test the own-brand initiative → range → style development handoff.
6. Complete customer/buyer/supplier/CRM UI and integration tests; the existing merchandising UI is not a substitute.

All CRM/INI canonical R3 implementation states remain `not_started`; all 10 candidate acceptance states remain `NOT_VERIFIED`.

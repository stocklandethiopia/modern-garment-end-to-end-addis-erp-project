# WP-01–WP-16 PostgreSQL table inventory and gap register

**Evidence:** PR #39 head `0b331c7a1d3103b01180baf28756bcbec9b1898a`; canonical base `55deb5c00639aab42607decada2fd5dae2647c11`; tested PR merge candidate `af24422cdba6c17ad5ab33b07323c91d9e59988f`.

**Exact runs:** [ERP CI #46256648275](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46256648275) and [combined WP verification #46256648283](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46256648283), both PASS. Laravel/PostgreSQL: **126 tests / 1,418 assertions**. Angular: **40 tests / 12 files**, production build PASS. WP-01 source evidence: 128 R3, 120 legacy GAR, 231 semantic dispositions; all 128 implementation flags remain `not_started`.

## Observed PostgreSQL 18 schema

| Metric | Value |
|---|---:|
| Tables / columns | 138 / 1,997 |
| Constraints / indexes | 2,679 / 528 |
| Foreign-key relationships | 475 |
| RLS enabled and forced | 134 tables |
| No RLS / FORCE RLS | 4 tables |

The four unforced relations are `migrations`, `users`, `password_reset_tokens`, `personal_access_tokens`. The three identity/recovery/token relations remain security-review required, not approved exclusions. `migrations` is framework metadata only.

The companion CSV contains all 138 physical relations and primary WP navigation labels. These labels are domain attribution only; some models are shared across work packages. They are not migration-origin proof or package/requirement acceptance. WP-01's requirements catalogue is a source/evidence artifact, not transactional tables. WP-16's `migrations` table does not constitute an installer or release evidence model.

## Observed table inventory by primary work package

### WP-02 (1)

`statutory_rule_versions`

### WP-03 (23)

`audit_events`, `branch_registrations`, `business_sites`, `entity_licences`, `inventory_locations`, `job_positions`, `legal_entities`, `operational_nodes`, `org_unit_manager_assignments`, `org_units`, `password_reset_tokens`, `personal_access_tokens`, `platform_audit_events`, `platform_operator_grants`, `platform_tenant_entitlements`, `position_reporting_relations`, `tenant_access_scope_modes`, `tenant_access_scopes`, `tenant_domain_role_assignments`, `tenant_invitations`, `tenant_memberships`, `tenants`, `users`

### WP-04 (29)

`assortment_account_terms`, `assortment_lines`, `assortment_plans`, `brand_strategy_versions`, `brands`, `collection_versions`, `collections`, `demand_forecast_runs`, `demand_forecasts`, `forecast_adjustments`, `initiative_decisions`, `initiative_evidence_policies`, `initiative_evidence_policy_rules`, `initiative_versions`, `initiatives`, `insight_sources`, `market_insight_event_receipts`, `market_insights`, `merchandising_decisions`, `otb_periods`, `otb_policies`, `otb_scenarios`, `price_list_lines`, `price_lists`, `promotion_eligibility`, `promotions`, `range_lines`, `range_plans`, `seasons`

### WP-05 (25)

`fit_decisions`, `fit_observations`, `fit_sessions`, `grade_rules`, `measurement_spec_points`, `measurement_spec_values`, `measurement_spec_versions`, `pattern_pieces`, `pattern_revisions`, `pattern_sets`, `product_brief_decisions`, `product_brief_versions`, `product_briefs`, `sample_requests`, `sample_rounds`, `style_bom_decisions`, `style_bom_lines`, `style_bom_substitution_candidates`, `style_bom_versions`, `style_revisions`, `styles`, `tech_pack_assets`, `tech_pack_decisions`, `tech_pack_delivery_receipts`, `tech_pack_versions`

### WP-06 (4)

`capacity_calendar_slots`, `operation_standard_versions`, `work_centres`, `work_shift_definitions`

### WP-07 (11)

`fabric_rolls`, `goods_receipt_lines`, `goods_receipts`, `material_lots`, `purchase_order_lines`, `purchase_orders`, `receipt_line_material_lots`, `sourcing_events`, `supplier_accounts`, `supplier_quotes`, `trim_lots`

### WP-08 (2)

`process_route_steps`, `process_route_versions`

### WP-09 (6)

`bundle_operation_events`, `cutting_bundles`, `inventory_transactions`, `production_execution_events`, `production_order_operations`, `production_orders`

### WP-10 (6)

`incentive_calculation_drafts`, `incentive_policy_versions`, `production_plan_lines`, `production_plan_versions`, `workforce_assignments`, `workforce_skill_records`

### WP-11 (5)

`quality_corrective_actions`, `quality_defect_catalog`, `quality_inspections`, `quality_nonconformances`, `quality_release_decisions`

### WP-12 (8)

`customer_credit_decisions`, `customer_order_lines`, `customer_orders`, `finished_goods_lots`, `finished_goods_reservations`, `finished_goods_transactions`, `shipment_lines`, `shipments`

### WP-13 (6)

`finance_accounts`, `finance_journal_lines`, `finance_journal_postings`, `finance_journal_reversals`, `finance_journals`, `finance_periods`

### WP-14 (2)

`payroll_run_drafts`, `payroll_run_lines`

### WP-15 (9)

`agent_action_events`, `agent_action_proposals`, `agent_approval_decisions`, `agent_run_audits`, `device_scan_events`, `document_assets`, `document_extraction_runs`, `integration_endpoint_registry`, `integration_outbox_events`

### WP-16 (1)

`migrations`

## Outstanding schema/functional gaps to carry into implementation

| WP | Present schema signal | Uncovered or not-yet-proven capabilities |
|---|---|---|
| WP-02 | Statutory rule versions | Normalized authority, instrument, clause, jurisdiction, applicability, obligation, legal review/approval and source lineage; official-source verification and qualified Ethiopian review. |
| WP-03 | Tenant/entity/site/location, memberships, scopes, platform entitlements/operators, org units and positions | Complete entity policy/calendars/numbering, target-record scopes, MFA/OIDC/SSO, retention/legal hold/export/recovery and independent audit integrity. SCOPED access stays fail-closed. |
| WP-04 | Initiative/insight, brand/range/assortment, OTB, price and promotion | General party/party-role/contact/address/account/contract CRM master; full forecast/price/margin lineage. |
| WP-05 | Briefs/styles/revisions, patterns/grading, measurement, samples/fit, BOM and tech pack | Complete 2D/3D asset rights/version lifecycle, colorway/size-range masters, style costing handover. |
| WP-06 | Operation standards, work centres, shifts, capacity | Time-study observations/allowances, reproducible SAM/SMV, machine/skill snapshots, line-balance and cost-sheet/component/overhead/freight/duty/FX/margin models. |
| WP-07 | Suppliers/quotes/sourcing, POs/receipts, lots/rolls/trims | Chemical/SDS/expiry, customs/import, complete UOM conversion and supplier compliance/contract lifecycle. |
| WP-08 | Route versions/steps | SOP/work-instruction versions, conditional route graph, acknowledgements, exception/rework routing and controlled release. |
| WP-09 | Production orders/operations/events, cutting bundles, inventory movement | Full WIP-unit genealogy, carton/packing hierarchy, subcontract custody and material-to-bundle-to-operation-to-carton replay. |
| WP-10 | Production plans, capacity/workforce/skills, incentive drafts | Individual performance lifecycle (including PROD-WP10-007), Kaizen/5S/Andon, downtime and complete line/hour actuals. |
| WP-11 | Defects, inspections, NC/CAPA and release decisions | Dedicated HSE/environmental/chemical incidents, exposure, permits/training and buyer sampling plans; main-only review-state migration stays under CAP-030. |
| WP-12 | Customer orders/credit, finished goods, reservations and shipments | POS/tenders, invoices/credit notes, returns/RMA/refunds, transfer/replenishment/allocation, carrier/load/vehicle, POD and reverse logistics. |
| WP-13 | Finance periods/accounts/journals/postings/reversals | AP/AR, supplier invoices/payments, cash/bank reconciliation, FX, VAT/withholding/customs tax, cost layers, fixed assets, budgets and close. |
| WP-14 | Payroll run drafts/lines | Person/employee/employment/contracts, onboarding/separation, attendance/rosters/leave/overtime, benefits/loans/pension, approved PAYE/pension vectors, payslips/final settlement. |
| WP-15 | Documents/extraction, integration/outbox, device scans, agent audit/proposal/approval/action | Workflow definitions/instances, notifications, import batches/mapping profiles, KPI/report models, capability/tool contracts and adapter health/replay. |
| WP-16 | Migration-history metadata and CI evidence | Installer/release candidate, SBOM/provenance/signature, migration plan, backup/restore, environment promotion, rollback and release approval evidence. |

## Acceptance rules

- This is the clean migrated CI schema snapshot; it is not production data or a business-process completion claim.
- Table existence does not close a requirement. CAP-004 still requires each requirement to map to actual service/source, API/OpenAPI, Angular journey, columns/constraints/RLS, events/workers, automated scenarios, runbook and exact-SHA proof.
- 128 R3 records and 120 legacy GAR IDs remain distinct; 231 semantic relationships are dispositioned (230 supported, one unsupported link rejected). No requirement equivalence, retirement or implementation status is inferred.
- Do not clone the 45-table SQLite reference or add empty placeholder tables to inflate counts.
- CAP-030 stays open until migration integration, upgrade/recovery proof and other candidate migration reconciliation are complete.

**Schema artifact:** ID `15307369518`; GitHub ZIP SHA-256 `c889c450814fe14e8c247e7a01e2cb081b08333f8e82ae6b40a06e125da5b396`. **Combined candidate artifact:** ID `15308540179`; SHA-256 `9ecb4f81c8e89154c54e9d6fa4620da0317c43146517d587c5109dfb51d57c5d`.


## Controlled schema baseline refresh after WP-11 migration 000038

Exact migration train on the current corrective-action branch now includes `2026_11_29_000038_repair_quality_inspection_review_state.php`. This adds the submitted-result snapshot column and replaces one prior constraint while preserving the same 138-table inventory. The PostgreSQL 18 catalog produced during exact-head run #46262597902 recorded 1,995 columns and 2,676 constraints (528 indexes, 474 foreign keys, 134 forced-RLS tables). The table-inventory gate is refreshed to those observed totals; it still fails on any subsequent unreviewed table/metric/RLS drift. The previous 1,994-column / 2,677-constraint values are the pre-000038 baseline, not a current expected value.


## Controlled schema baseline refresh after WP-14 evidence migrations 000039–000041

The current controlled migration train now includes 000039 (stored statutory source-document reference), 000040 (payroll line evidence hash) and 000041 (payroll run-line immutability). The exact PostgreSQL 18 catalog on the resulting clean migration run recorded **138 tables, 1,997 columns, 2,679 constraints, 528 indexes and 475 foreign-key relationships**; 134 tables remain RLS-enabled and forced. Relative to the immediately prior 000038 baseline (138 / 1,995 / 2,676 / 528 / 474), this train adds two columns, three constraints and one foreign-key relationship, without changing the physical table set or the approved RLS boundary. The CI validator is refreshed to these exact observed totals; no migration or RLS gate is removed.

# WP-01 CAP-004 method-level trace — WP-05 PLM, WP-06 costing and IE

**Trace date:** 30 November 2026  
**Source baseline:** immutable WP-01 R3 archive SHA-256 `44f69b36d6ed389633d4e305dacfa825fbdffb99d78cc903e3f050761811a6e7`  
**Target requirements:** PLM-001–005, CST-001–005 and IEP-001–005 (15 records).  
**Disposition:** source foundations inspected; all 15 requirement acceptance states remain NOT_VERIFIED.

## 1. PLM — Design studio, technical product development, measurements, patterns, samples and technical release

| R3 ID | Existing source and candidate evidence | Missing / unverified acceptance |
|---|---|---|
| PLM-001 | Versioned product briefs/styles/style revisions store target consumer, product need, fit/construction intent, materials and colour direction. Tech-pack assets allow technical flats, construction details, artwork and label references. | No full design-studio asset lifecycle for moodboards, inspiration boards, sketches, print/trim/artwork revisions, 2D/3D source files and collaborative design review was found. Asset references do not constitute a complete CAD/creative workbench. |
| PLM-002 | Measurement specification versions/points/values, pattern sets/revisions, pattern pieces and grade rules are tenant-scoped and version-linked to style revisions. Pattern approval requires an approved measurement version. | CAD application/file interoperability, graded-pattern geometry/markers, nested size-range/piece completeness and external 2D CAD validation are not demonstrated. Pattern-piece metadata and grade increments are not proof of full pattern/CAD workflow acceptance. |
| PLM-003 | Sample fit observations reference approved measurements; virtual-fit report is an allowed tech-pack asset type. | No 3D garment model, avatar/body model, material physics, simulation engine, virtual-fit provider or linked simulation review runtime was found. Physical sample/fit workflow does not silently substitute for 3D capability. |
| PLM-004 | Sample requests support sample types PROTOTYPE/FIT/SIZE_SET/SALESMAN/PHOTO/PRE_PRODUCTION/WASH_TEST/STRIKE_OFF/PILOT/COUNTER; sample rounds, start/complete lifecycle, fit sessions, point observations, submission and reviewer decisions are implemented. | Full sample-room capacity/queue scheduling, material reservation/consumption, sample operator/team/skill assignment, physical sample inventory and fit-to-correction/rework/fit-model history are not proven end to end. |
| PLM-005 | Versioned style BOM and substitutions; revision-linked tech packs; asset verification/review; release readiness; immutable manifest SHA; controlled RELEASE state and delivery acknowledgement are implemented as candidate sources. | Full BOM consumption/wastage/scrap/substitution valuation, material supplier/lot/UOM resolution across WP-07, care/label/pack compliance and complete production handover snapshot acceptance remain open. Migration keeps BOM material resolution `UNVERIFIED_WP07` until the sourcing dependency is proven. |

**Exact source paths**
- `backend/app/Http/Controllers/ProductDevelopment/ProductDevelopmentController.php` (blob `06c04ef6ae2b0cdd85607558df80c3f9f06a9fb8`): brief/style list/detail/create, revision, submit, decision.
- `backend/app/Http/Controllers/ProductDevelopment/MeasurementPatternController.php` (blob `e85b9c251b08b829739b926a4e3d9d16ffb655cf`): measurement spec create/approve, pattern set/revision create/approve, measurement and grade validation.
- `backend/app/Http/Controllers/ProductDevelopment/SampleFitController.php` (blob `9381b0ac1f6d0a0f4053cbc61465782aa53e10a2`): request and round create/start/complete; fit session create/observations/submit/decision.
- `backend/app/Http/Controllers/ProductDevelopment/BomTechnicalPackController.php` (blob `a37e72845d1d5ecd19456a2454fb7db70af59c64`) and `backend/app/Services/ProductDevelopment/BomTechnicalPackService.php` (blob `e4f5cde8c8b7401c0c4f3f99d03587ed11de3c66`): BOM versions/lines/substitution, submit/decision, tech-pack version/assets/review, release readiness and release.
- Migrations: `2026_11_22_000006_create_product_development_brief_and_style_tables.php` (blob `147d628807f977dd6059a2f2786ebe637bdd41bf`); `000007_create_measurement_spec_and_pattern_grading_tables.php` (blob `c677ae15a9ddd8ef2edf223c97297d929c93f7c0`); `000009_create_sample_room_and_fit_workflow_tables.php` (blob `71692bb21a1b0eeafde0fb5b5944c9080a6eacd7`); `000012_create_bom_and_tech_pack_controlled_releases.php` (blob `dddd879be85f858cb44c6d6874cebd8dc32b62b5`).
- Angular: `frontend/src/app/features/product-development/product-development.component.*`, `technical-product-development.component.*`, `sample-fit.component.*`, `product-development.service.ts`. The service spec tests request contracts, but no dedicated component spec for all design/sample/tech-pack user journeys was found.

The current Angular service spec `product-development.service.spec.ts` (blob `cf4702c55dadc18be49e1523fa73034ee674fb7a`) covers brief list/detail and independent decisions, style/revision, measurement spec approval, pattern revision approval, sample request/round, fit observations and independent fit decision. These are frontend HTTP-service tests, not a complete backend feature/tenant/RLS/physical-sample factory acceptance suite.

## 2. CST — Costing, pricing, margin, quotation and profitability

| R3 ID | Existing source and candidate evidence | Missing / unverified acceptance |
|---|---|---|
| CST-001 | Product brief stores target price and target cost; BOM stores material/quantity inputs; IE has approved operation-standard/SMV candidates; sourcing quotes and commercial pricing exist. | No complete authoritative product/order costing service was found that calculates BOM consumption + route/SMV + labor + machine/overhead + subcontract + freight/duty/FX from approved sources and controlled revisions. |
| CST-002 | Prices and OTB use decimal-safe values; sourcing stores supplier quote unit/lead days; style/BOM and operation standard records are versioned. | No unified, traceable cost-component ledger with rate assumptions/effective dates for material, labor, machine, overhead, subcontract, freight, customs duty, FX and actual variance was found. |
| CST-003 | `CommercialPricingController` maintains price lists/lines and promotions/eligibility with approval; assortment-account terms has approved wholesale/reseller terms; OTB scenarios have approval. | Target-cost-to-margin approval, customer quote/quotation revisions, rebate and commission policy/settlement approval are not a complete source-linked quotation workflow. |
| CST-004 | Demand forecast/OTB and commercial pricing expose plan/simulation values. | Standard versus planned versus actual product/order cost comparison and variance reconciliation to posted material, labor, subcontract, freight and GL data were not found as a complete cost ledger. |
| CST-005 | Finance journals and pricing/assortment data provide downstream inputs. | No approved style/collection/order/channel/customer profitability service with linked actual accounting/stock valuation, rebates, returns and channel cost has been found. |

**Source disposition:** CST remains a candidate mapping only. The commercial price-list/promotion controller is a selling-price capability, not proof of full standard product costing. No dedicated cost-engine/COGS/profitability UI and no CST-specific feature acceptance test were found.

## 3. IEP — Method study, SMV/SAM, operation, capacity, line balance and skills

| R3 ID | Existing source and candidate evidence | Missing / unverified acceptance |
|---|---|---|
| IEP-001 | `operation_standard_versions` stores observed cycle count, rating basis, allowance basis, effective period, approval and ergonomic risk review. Controller/service support version creation/approval. | No complete digital time-study observation sheet/sample distribution, observer/worker/machine/method evidence, standard formula/rating/allowance validation or calibrated site-study acceptance test was found. |
| IEP-002 | Work centres model department and machine family; operation standards, worker skill records and workforce assignments link operation, work centre, shift and skill record. | Required machine/attachment, ergonomic controls, quality-critical points and approved work method are not shown as complete per-operation master and line execution controls. |
| IEP-003 | Work centres, shift definitions, capacity calendar slots, maintenance minutes/reserved minutes, production plan versions/lines and skill records exist. | No complete constraint solver joins labor availability, skills, machine family, process capability, maintenance/changeover and route precedence into an accepted shift/site capacity plan. |
| IEP-004 | Production plan lines capture work centre, operation, capacity slot, quantity, minutes and planned time interval. | No proven line-balance optimizer, bottleneck detection, staffing reallocation/WIP-capacity scenario, explanation of proposed changes and factory-level acceptance test was found. |
| IEP-005 | Operation standard versions are versioned, approved and superseded; assignment/skill records are separately stored. | A measured before/after baseline, operator training acknowledgement, approval of method change, historical standard replay and controlled effective-date propagation to every dependent plan/order are not complete acceptance evidence. |

**Exact source paths**
- `backend/app/Http/Controllers/Planning/IndustrialEngineeringController.php` (blob `f52901a4b858fd0501a501f171086ba28d721f01`): work-centre, shift, capacity slot, operation standard, approval, plan, plan line, worker skill, assignment and confirmation endpoints.
- `backend/app/Services/Planning/IndustrialEngineeringService.php` (blob `0f78e6183ef275e1c4efce311f2446b1984448f4`): `createWorkCentre`, `createShift`, `createCapacitySlot`, `createStandardVersion`, `approveStandardVersion`, `createPlanVersion`, `addPlanLine`, `approvePlan`, `recordWorkerSkill`, `assignWorkerToOperation`, `confirmWorkerAssignment`.
- Migration `2026_11_26_000019_create_ie_capacity_and_workforce_controls.php` (blob `d048680b7eda32ef067e147b5ab6e3eaed4a7a4f`) creates operation_standard_versions, work_centres, work_shift_definitions, capacity_calendar_slots, production_plan_versions/lines, workforce_skill_records/assignments and incentive policy/calculation drafts with tenant RLS and approval checks.
- No dedicated IEP backend test file or full IE/line-planning Angular workbench was found in the current tree inventory.

## 4. Test and dependency boundary

- Product Development Angular service tests assert the API contract for brief/style/measurement/pattern/sample/fit operations, but do not execute backend PostgreSQL business logic.
- No PLM/IE-specific PHPUnit feature tests were found in `backend/tests/Feature` or `Unit`; the available tests are generic RLS/schema or other domain tests.
- No 3D fitting/visualization runtime or 3D provider adapter was found.
- BOM release deliberately retains `material_resolution_status = UNVERIFIED_WP07`; substitution candidates retain quality approval `PENDING_WP11`. These are explicit dependency controls, not accepted material/quality gates.
- No costing engine was found as a bounded context; selling price, target cost fields and OTB are not sufficient for full costing/profitability acceptance.

## 5. Required build order

1. PLM: complete creative asset/revision library and pattern/CAD adapter contract, preserving file hashes and technical approval; add virtual 3D provider abstraction as optional specialist integration while keeping physical-fit approvals.
2. PLM: complete sample-room capacity, material reservation/consumption, sample purposes/rounds, fit-to-rework and production handover UI/API/E2E.
3. CST: build revision-bound costing engine with exact decimals and traced BOM, approved SAM, supplier quote/UOM, labor/overhead, subcontract, landed cost and FX inputs; add standard/planned/actual and profitability rollups.
4. IEP: add observable time-study records/calibration, operation skill/machine/attachment/ergonomic controls, capacity feasibility and explainable line-balance recommendations with before/after baseline.
5. Add backend PG18/RLS feature suites and user-journey Angular tests for all PLM/CST/IEP ATs; run factory representative synthetic UAT before acceptance.

All PLM/CST/IEP canonical R3 implementation states remain `not_started`; all 15 candidate acceptance states remain `NOT_VERIFIED`.

import test from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { validateRequirementExceptionScenarios } from '../scripts/wp01-r3-exception-scenarios.mjs';
import { validateNfrEvidenceOwnerCell } from '../scripts/wp01-nfr-evidence.mjs';
import {
  extractTraceSourcePaths,
  findMissingTraceSourcePaths,
  hasRequiredSupportingTasks,
  isCompletionRuntimeDisposition,
} from '../scripts/wp01-cap004-trace-integrity.mjs';

const output = execFileSync('node', ['scripts/verify-wp01-r3-cap004-method-trace-register.mjs'], {
  encoding: 'utf8',
  env: process.env,
});

test('CAP-004 method trace register preserves all 128 R3 records and honest trace depth', () => {
  assert.match(output, /128\/128 immutable R3 IDs, 21 copied source fields/);
  assert.match(output, /55 identifier-level candidates; 68 domain-summary-only; 5 no-runtime-source findings/);
  assert.match(output, /All GAR dispositions, rationales, follow-ups, reviewers and mapped task evidence match/);
  assert.match(output, /128\/128 primary mappings; 110 primary tasks in the owning WP; 18 explicit cross-WP mappings/);
  assert.match(output, /Source-to-runtime projection: 128\/128 unique requirement rows; 18 columns isolate task ownership, implementation paths, verification evidence, and explicit runtime gaps/);
  assert.match(output, /related foundations are distinguished from dedicated implementations; missing paths are explicit and no requirement is accepted by the trace/);
  assert.match(output, /Requirement decomposition: 128\/128 rows include accountable roles, preconditions, workflows, data, outputs, controls, downstream consumers and mapping rationale/);
  assert.match(output, /Business scenario catalogue: 128\/128 requirements define rejection, retry, cancellation, reversal, hold, rework, expiry, concurrency and recovery/);
  assert.match(output, /NFR qualification: 33\/33 unique targets include substantive verification evidence and separately validated WP ownership/);
  assert.match(output, /all 128 acceptance states remain NOT_VERIFIED/);
  assert.match(output, /not business acceptance or requirement completion/);
});

test('CAP-004 validator emits its trace summary once', () => {
  const summaryLine = '128/128 immutable R3 IDs, 21 copied source fields, WPs, bounded contexts and AT identifiers preserved.';
  assert.equal(output.split(summaryLine).length - 1, 1);
});

test('worker and runbook trace paths are validated against the exact checkout', () => {
  assert.deepEqual(
    findMissingTraceSourcePaths(
      'Worker implementation: backend/app/Jobs/DispatchOutboxMessages.php',
      (sourcePath) => sourcePath === 'backend/app/Jobs/DispatchOutboxMessages.php',
    ),
    [],
  );
  assert.deepEqual(
    findMissingTraceSourcePaths(
      'Worker implementation: backend/app/Jobs/MissingOutboxWorker.php',
      () => false,
    ),
    ['backend/app/Jobs/MissingOutboxWorker.php'],
  );
  assert.deepEqual(
    findMissingTraceSourcePaths(
      'Runbook: docs/runbooks/wp02/regulatory-source-operations.md',
      () => false,
    ),
    ['docs/runbooks/wp02/regulatory-source-operations.md'],
  );
});

test('explicit no-source and NOT_FOUND dispositions remain valid gap evidence', () => {
  assert.deepEqual(
    findMissingTraceSourcePaths(
      'No dedicated durable event worker was found in backend/app/Jobs; implementation remains open.',
      () => false,
    ),
    [],
  );
  assert.deepEqual(
    findMissingTraceSourcePaths(
      'NOT_FOUND: no customer-neutral party controller or service exists.',
      () => false,
    ),
    [],
  );
});

test('relative sibling and basename-only source paths resolve to exact repository files', () => {
  const existing = new Set([
    'backend/app/Http/Controllers/Auth/TokenController.php',
    'backend/app/Http/Controllers/Enterprise/TenantController.php',
    'backend/app/Http/Controllers/Enterprise/TenantInvitationController.php',
    'backend/app/Http/Controllers/Enterprise/TenantMembershipController.php',
    'backend/app/Http/Controllers/Enterprise/AccessScopeController.php',
    'backend/app/Services/Tenant/TenantContextResolver.php',
    'backend/app/Services/Tenant/TenantMembershipService.php',
    'backend/app/Services/Tenant/ScopedAccessService.php',
  ]);
  const trace = [
    'Existing identity/security foundations: backend/app/Http/Controllers/Auth/TokenController.php',
    'Enterprise/TenantController.php',
    'TenantInvitationController.php',
    'TenantMembershipController.php',
    'AccessScopeController.php',
    'backend/app/Services/Tenant/TenantContextResolver.php',
    'TenantMembershipService.php',
    'ScopedAccessService.php',
  ].join('; ');

  assert.deepEqual(
    extractTraceSourcePaths(trace, sourcePath => existing.has(sourcePath)),
    [...existing],
  );
});

test('bare filenames resolve only when the exact repository tree has one matching basename', () => {
  const files = new Set([
    'backend/app/Http/Controllers/Distribution/FinishedGoodsController.php',
    'backend/app/Services/Inventory/InventoryLedgerService.php',
    'frontend/src/app/features/manufacturing/manufacturing-routes.service.spec.ts',
  ]);
  const basenameIndex = new Map([
    ['FinishedGoodsController.php', ['backend/app/Http/Controllers/Distribution/FinishedGoodsController.php']],
    ['InventoryLedgerService.php', ['backend/app/Services/Inventory/InventoryLedgerService.php']],
    ['manufacturing-routes.service.spec.ts', ['frontend/src/app/features/manufacturing/manufacturing-routes.service.spec.ts']],
  ]);
  const lookup = sourcePath => files.has(sourcePath);
  lookup.resolveBasename = basename => basenameIndex.get(basename) ?? [];

  const distributionTrace = [
    'Partial order foundation: backend/app/Http/Controllers/Distribution/FinishedGoodsController.php',
    'InventoryLedgerService.php.',
  ].join('; ');
  assert.deepEqual(
    extractTraceSourcePaths(distributionTrace, lookup),
    [
      'backend/app/Http/Controllers/Distribution/FinishedGoodsController.php',
      'backend/app/Services/Inventory/InventoryLedgerService.php',
    ],
  );

  const manufacturingTrace = [
    'Test evidence: backend/tests/Unit/RouteConditionEvaluatorTest.php',
    'manufacturing-routes.service.spec.ts',
  ].join('; ');
  const manufacturingLookup = sourcePath => sourcePath === 'backend/tests/Unit/RouteConditionEvaluatorTest.php'
    || files.has(sourcePath);
  manufacturingLookup.resolveBasename = basename => basenameIndex.get(basename) ?? [];
  assert.deepEqual(
    extractTraceSourcePaths(manufacturingTrace, manufacturingLookup),
    [
      'backend/tests/Unit/RouteConditionEvaluatorTest.php',
      'frontend/src/app/features/manufacturing/manufacturing-routes.service.spec.ts',
    ],
  );
});

test('ambiguous bare filenames remain unresolved instead of selecting an arbitrary file', () => {
  const files = new Set([
    'backend/app/Services/Finance/FinanceControlService.php',
    'backend/app/Services/Finance/PostingService.php',
    'backend/app/Services/Inventory/PostingService.php',
  ]);
  const lookup = sourcePath => files.has(sourcePath);
  lookup.resolveBasename = basename => basename === 'PostingService.php'
    ? [
      'backend/app/Services/Finance/PostingService.php',
      'backend/app/Services/Inventory/PostingService.php',
    ]
    : [];

  // With no preceding directory context, this basename is ambiguous in the
  // exact checkout. The validator must retain it as an unresolved reference.
  assert.deepEqual(
    extractTraceSourcePaths('PostingService.php', lookup),
    ['PostingService.php'],
  );
  assert.deepEqual(
    findMissingTraceSourcePaths('PostingService.php', lookup),
    ['PostingService.php'],
  );

  // Explicit directory context remains authoritative even when the basename
  // occurs elsewhere in the repository.
  const siblingTrace = [
    'Finance implementation: backend/app/Services/Finance/FinanceControlService.php',
    'PostingService.php',
  ].join('; ');
  assert.deepEqual(
    extractTraceSourcePaths(siblingTrace, lookup),
    [
      'backend/app/Services/Finance/FinanceControlService.php',
      'backend/app/Services/Finance/PostingService.php',
    ],
  );
  assert.deepEqual(findMissingTraceSourcePaths(siblingTrace, lookup), []);
});

test('trailing sentence punctuation is removed before relative source path validation', () => {
  const first = 'backend/database/migrations/2026_11_26_000026_create_customer_credit_decision_controls.php';
  const second = 'backend/database/migrations/create_payroll_line_evidence_hash.php';
  const trace = [
    'Migration: ' + first,
    'create_payroll_line_evidence_hash.php.',
  ].join('; ');

  assert.deepEqual(
    extractTraceSourcePaths(trace, sourcePath => sourcePath === first || sourcePath === second),
    [first, second],
  );
  assert.deepEqual(
    findMissingTraceSourcePaths(trace, sourcePath => sourcePath === first),
    [second],
  );
});

test('completion-prefixed dispositions reject Unicode dash variants without rejecting candidate states', () => {
  for (const value of [
    'ACCEPTED',
    'ACCEPTED: exact acceptance has passed',
    'COMPLETE — all requirements implemented',
    'COMPLETED: verified',
    'IMPLEMENTED: all source and acceptance tests passed',
    'PRODUCTION_READY: ready for production',
    'PRODUCTION READY — release qualified',
    'PRODUCTION–READY: en dash cannot bypass the guard',
    'PRODUCTION—READY: em dash cannot bypass the guard',
    'PRODUCTION‐READY: unicode hyphen cannot bypass the guard',
    'RELEASE QUALIFIED: all release gates passed',
  ]) {
    assert.equal(isCompletionRuntimeDisposition(value), true, value);
  }

  for (const value of [
    'IMPLEMENTED_CANDIDATE: source exists but acceptance is open',
    'PARTIAL_FOUND_NOT_ACCEPTED: foundations only',
    'NO_DEDICATED_RUNTIME_SOURCE: implementation remains open',
    'RELEASE_CONTROL_FOUND_NOT_ACCEPTED: release gates remain open',
    'NOT_FOUND: no runtime source',
  ]) {
    assert.equal(isCompletionRuntimeDisposition(value), false, value);
  }
});

test('cross-WP primary task mappings require at least one supporting task', () => {
  assert.equal(hasRequiredSupportingTasks('CROSS_WP_PRIMARY_TASK_WITH_EXPLICIT_DEPENDENCIES', []), false);
  assert.equal(hasRequiredSupportingTasks('CROSS_WP_PRIMARY_TASK_WITH_EXPLICIT_DEPENDENCIES', ['PROD-WP12-004']), true);
  assert.equal(hasRequiredSupportingTasks('PRIMARY_TASK_IN_OWNING_WP', []), true);
});


test('exception scenario validator requires all nine categories with one R3-specific path each', () => {
  const valid = [
    'Rejection[APPLICABLE]: For R3-001, reject invalid actor and prove no partial update while preserving the prior state.',
    'Retry[APPLICABLE]: For R3-001, retry identical key and payload and assert one durable effect and one returned result.',
    'Cancellation[APPLICABLE]: For R3-001, cancel the draft before commitment, preserve the original audit history, and assert that no downstream event is emitted.',
    'Reversal[NOT_APPLICABLE]: For R3-001, not applicable to this requirement because it defines a versioned master record and has no posted stock, finance or production ledger effect.',
    'Hold[APPLICABLE]: For R3-001, block the transition until required evidence and accountable authority are present and current.',
    'Rework[APPLICABLE]: For R3-001, correct the failed record through a linked controlled revision and repeat the review.',
    'Expiry[APPLICABLE]: For R3-001, enforce effective dates and reject expired or superseded evidence before use, then assert the workflow stays blocked.',
    'Concurrency[APPLICABLE]: For R3-001, race two updates and prove one valid version transition with stale conflict evidence.',
    'Recovery[APPLICABLE]: For R3-001, inject a worker/database failure and prove rollback, durable replay and reconciliation.',
  ].join(' || ');
  assert.equal(validateRequirementExceptionScenarios(valid,'R3-001').valid,true);
  assert.equal(validateRequirementExceptionScenarios(valid.replace(' || Expiry[APPLICABLE]:',''),'R3-001').valid,false);
  assert.equal(validateRequirementExceptionScenarios(valid.replace(' || Hold[APPLICABLE]:',' || Hold[APPLICABLE]: For R3-001, duplicate category content is intentionally invalid. || Hold[APPLICABLE]:'),'R3-001').valid,false);
});

test('not-applicable reversal requires an explicit domain reason and every scenario is tied to its R3 ID', () => {
  const valid = [
    'Rejection[APPLICABLE]: For R3-002, reject missing evidence, preserve the prior record and assert no partial business commit is visible.',
    'Retry[APPLICABLE]: For R3-002, replay the same idempotent command, return the same result and assert exactly one durable effect is persisted.',
    'Cancellation[APPLICABLE]: For R3-002, cancel a draft before approval, preserve the prior audit history and assert no release event is emitted.',
    'Reversal[NOT_APPLICABLE]: For R3-002, not applicable to this requirement because it changes a versioned master record and does not post a ledger or inventory movement.',
    'Hold[APPLICABLE]: For R3-002, hold the workflow when a mandatory source or required authority is missing and assert no downstream transition occurs.',
    'Rework[APPLICABLE]: For R3-002, correct the failed version, submit the controlled replacement for review and preserve the prior revision evidence.',
    'Expiry[APPLICABLE]: For R3-002, reject expired or superseded effective-dated evidence before transition and assert the source remains blocked.',
    'Concurrency[APPLICABLE]: For R3-002, reject stale concurrent updates, preserve the winning version and record the losing actor and correlation evidence.',
    'Recovery[APPLICABLE]: For R3-002, recover from a worker interruption, replay durable work and prove no partial business state was committed.',
  ].join(' || ');
  assert.equal(validateRequirementExceptionScenarios(valid,'R3-002').valid,true);
  assert.equal(validateRequirementExceptionScenarios(valid.replace('not applicable to this requirement because it changes a versioned master record and does not post a ledger or inventory movement','nothing'),'R3-002').valid,false);
  assert.equal(validateRequirementExceptionScenarios(valid,'R3-999').valid,false);
});


test('CRM cancellation, hold and rework scenarios must describe party and supplier lifecycles', () => {
  const requirementId = 'CRM-003';
  const valid = [
    'Rejection[APPLICABLE]: For CRM-003, reject supplier qualification when due-diligence evidence or required authority is absent, preserve the prior supplier record, and assert that no sourcing eligibility is granted.',
    'Retry[APPLICABLE]: For CRM-003, replay the identical supplier qualification command and evidence hash, return the same decision, and assert that one qualification history entry is committed.',
    'Cancellation[APPLICABLE]: For CRM-003, withdraw a draft supplier qualification before sourcing eligibility; for an already approved supplier, record controlled suspension or disqualification and review open purchase orders.',
    'Reversal[NOT_APPLICABLE]: For CRM-003, not applicable to this requirement because supplier qualification changes a governed master-data status and does not post a stock, finance or production ledger effect.',
    'Hold[APPLICABLE]: For CRM-003, hold supplier qualification when due-diligence evidence, conflict declarations, screening results, quality certificates or licences are missing, stale or unresolved.',
    'Rework[APPLICABLE]: For CRM-003, return the supplier due-diligence pack for correction, capture missing beneficial ownership and quality evidence, preserve prior findings, and require independent requalification.',
    'Expiry[APPLICABLE]: For CRM-003, expire supplier certificates and periodic reviews by their effective dates, block sourcing eligibility after expiry, and preserve the prior qualification decision.',
    'Concurrency[APPLICABLE]: For CRM-003, race two supplier qualification decisions and permit only one valid version transition while recording the losing actor and stale evidence.',
    'Recovery[APPLICABLE]: For CRM-003, recover supplier qualification after a database or worker failure by rolling back partial state, replaying durable work and reconciling the final supplier status.',
  ].join(' || ');
  assert.equal(validateRequirementExceptionScenarios(valid, requirementId).valid, true);
  const misclassified = valid
    .replace(/Cancellation\[APPLICABLE\]:[^|]+/, 'Cancellation[APPLICABLE]: For CRM-003, withdraw a draft initiative, range or assortment before downstream commitment and preserve its versioned merchandising history.')
    .replace(/Hold\[APPLICABLE\]:[^|]+/, 'Hold[APPLICABLE]: For CRM-003, hold initiative, range or assortment release while merchandising approvals and forecast assumptions are incomplete.')
    .replace(/Rework\[APPLICABLE\]:[^|]+/, 'Rework[APPLICABLE]: For CRM-003, revise initiative assumptions, range, assortment, forecast and pricing inputs and rerun demand planning.');
  assert.equal(validateRequirementExceptionScenarios(misclassified, requirementId).valid, false);
});

test('NFR evidence and owner are independently required and parsed', () => {
  const validCases = [
    ['k6 result artifact, endpoint group and percentile output; WP-16', 'WP-16'],
    ['Query plan, interactive result size, queue completion and reconciliation report; WP-12/WP-13/WP-15/WP-16', 'WP-12/WP-13/WP-15/WP-16'],
    ['Browser trace, route measurements, axe scan and manual keyboard test evidence; WP-03–WP-15', 'WP-03–WP-15'],
    ['Load report, failed-job metrics, rollback tests and recovery artifact; all WPs', 'all WPs'],
    ['Scripted browser journeys and usability task checklist with review evidence; WP-03–WP-15', 'WP-03–WP-15'],
  ];
  for (const [cell, owner] of validCases) {
    const parsed = validateNfrEvidenceOwnerCell(cell);
    assert.equal(parsed.valid, true, cell);
    assert.equal(parsed.owner, owner);
    assert.ok(parsed.evidence.length >= 20);
  }
  for (const cell of ['WP-16', '; WP-16', 'Substantive test report and result artifact', 'WP-16; WP-16', 'just an owner label; backend team']) {
    assert.equal(validateNfrEvidenceOwnerCell(cell).valid, false, cell);
  }
});


test('NFR placeholder evidence and nonexistent work-package owners are rejected', () => {
  const invalid = [
    'No verification evidence is defined for this item yet; WP-16',
    'A sufficiently long narrative that describes what should happen and why, but does not identify any concrete record or tangible work product; WP-16',
    'No test report is available for this target; WP-03',
    'Verification evidence is pending and not yet provided; WP-12',
    'Measurement report, load checks and artifact reference; WP-99',
    'Measurement report, load checks and artifact reference; WP-03–WP-99',
    'Measurement report, load checks and artifact reference; WP-03–WP-17',
    'Measurement report, load checks and artifact reference; WP-16–WP-03',
    'Measurement report, load checks and artifact reference; WP-03–WP-15/WP-09',
  ];
  for (const cell of invalid) {
    assert.equal(validateNfrEvidenceOwnerCell(cell).valid, false, cell);
  }

  const valid = [
    ['Migration test report, exact schema artifact and RLS assertions; WP-00', [0]],
    ['Release evidence manifest, clean installer run and recovery report; WP-16', [16]],
    ['Tenant isolation test matrix and adversarial export report; WP-03–WP-15', Array.from({ length: 13 }, (_, i) => i + 3)],
    ['API contract tests, event replay report and latency measurements; WP-12/WP-13/WP-15/WP-16', [12, 13, 15, 16]],
    ['Load test, restore rehearsal and reconciled artifact; all WPs', Array.from({ length: 17 }, (_, i) => i)],
  ];
  for (const [cell, expectedPackages] of valid) {
    const result = validateNfrEvidenceOwnerCell(cell);
    assert.equal(result.valid, true, cell);
    assert.deepEqual(result.packages, expectedPackages);
  }
});

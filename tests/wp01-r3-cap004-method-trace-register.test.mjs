import test from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { validateRequirementExceptionScenarios } from '../scripts/wp01-r3-exception-scenarios.mjs';
import {
  findMissingTraceSourcePaths,
  hasRequiredSupportingTasks,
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
  assert.match(output, /NFR qualification: 33\/33 unique targets include verification evidence and an owning WP/);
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

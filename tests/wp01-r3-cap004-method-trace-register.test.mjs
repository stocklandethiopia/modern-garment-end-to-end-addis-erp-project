import test from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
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


test('basename-only trace files resolve to the preceding explicit directory', () => {
  const trace = 'Evidence: backend/tests/Feature/EnterpriseOrganizationStructureTest.php; DomainRlsSecurityTest.php';
  assert.deepEqual(
    extractTraceSourcePaths(trace),
    [
      'backend/tests/Feature/EnterpriseOrganizationStructureTest.php',
      'backend/tests/Feature/DomainRlsSecurityTest.php',
    ],
  );
});

test('trailing sentence punctuation is removed before basename-only path validation', () => {
  const trace = [
    'Migration: backend/database/migrations/2026_11_26_000026_create_customer_credit_decision_controls.php',
    'create_payroll_line_evidence_hash.php.',
  ].join('; ');
  assert.deepEqual(
    findMissingTraceSourcePaths(
      trace,
      (sourcePath) => sourcePath === 'backend/database/migrations/2026_11_26_000026_create_customer_credit_decision_controls.php'
        || sourcePath === 'backend/database/migrations/create_payroll_line_evidence_hash.php',
    ),
    [],
  );
  assert.deepEqual(
    findMissingTraceSourcePaths(trace, () => false),
    [
      'backend/database/migrations/2026_11_26_000026_create_customer_credit_decision_controls.php',
      'backend/database/migrations/create_payroll_line_evidence_hash.php',
    ],
  );
});

test('basename-only paths are checked, not silently skipped', () => {
  const trace = 'Evidence: backend/tests/Feature/EnterpriseOrganizationStructureTest.php; DomainRlsSecurityTest.php';
  assert.deepEqual(
    findMissingTraceSourcePaths(
      trace,
      (sourcePath) => sourcePath === 'backend/tests/Feature/EnterpriseOrganizationStructureTest.php',
    ),
    ['backend/tests/Feature/DomainRlsSecurityTest.php'],
  );
  assert.deepEqual(
    findMissingTraceSourcePaths('Evidence: MissingTest.php', () => false),
    ['MissingTest.php'],
  );
});

test('validator rejects status prefixes that claim runtime completion', () => {
  for (const value of [
    'ACCEPTED',
    'ACCEPTED: exact acceptance has passed',
    'COMPLETE — all requirements implemented',
    'COMPLETED: verified',
    'IMPLEMENTED: all source and acceptance tests passed',
    'PRODUCTION_READY: ready for production',
    'PRODUCTION READY — release qualified',
    'PRODUCTION–READY: typographic en dash must not bypass the guard',
    'PRODUCTION—READY: typographic em dash must not bypass the guard',
    'PRODUCTION‐READY: unicode hyphen must not bypass the guard',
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


test('relative sibling and basename paths resolve through actual directory context', () => {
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
    extractTraceSourcePaths(trace),
    [
      'backend/app/Http/Controllers/Auth/TokenController.php',
      'backend/app/Http/Controllers/Enterprise/TenantController.php',
      'backend/app/Http/Controllers/Enterprise/TenantInvitationController.php',
      'backend/app/Http/Controllers/Enterprise/TenantMembershipController.php',
      'backend/app/Http/Controllers/Enterprise/AccessScopeController.php',
      'backend/app/Services/Tenant/TenantContextResolver.php',
      'backend/app/Services/Tenant/TenantMembershipService.php',
      'backend/app/Services/Tenant/ScopedAccessService.php',
    ],
  );
});

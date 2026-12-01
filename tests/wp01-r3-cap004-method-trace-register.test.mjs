import test from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';

const output = execFileSync('node', ['scripts/verify-wp01-r3-cap004-method-trace-register.mjs'], {
  encoding: 'utf8',
  env: process.env,
});

test('CAP-004 method trace register preserves all 128 R3 records and honest trace depth', () => {
  assert.match(output, /128\/128 immutable R3 IDs, 21 copied source fields/);
  assert.match(output, /55 identifier-level candidates; 68 domain-summary-only; 5 no-runtime-source findings/);
  assert.match(output, /All GAR dispositions, rationales, follow-ups, reviewers and mapped task evidence match/);
  assert.match(output, /128\/128 primary mappings; 110 primary tasks in the owning WP; 18 explicit cross-WP mappings/);
  assert.match(output, /Source-to-runtime matrix: 128\/128 requirements have separate controller\/service, API route, migration\/schema, Angular route\/component, event\/worker, test, runbook and runtime disposition fields/);
  assert.match(output, /related foundations are distinguished from dedicated implementations; missing paths are explicit and no requirement is accepted by the trace/);
  assert.match(output, /all 128 acceptance states remain NOT_VERIFIED/);
  assert.match(output, /not business acceptance or requirement completion/);
});

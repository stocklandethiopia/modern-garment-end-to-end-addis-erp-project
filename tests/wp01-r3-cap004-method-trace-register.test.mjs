import test from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';

const output = execFileSync('node', ['scripts/verify-wp01-r3-cap004-method-trace-register.mjs'], {
  encoding: 'utf8',
  env: process.env,
});

test('CAP-004 method trace register preserves all 128 R3 IDs and honest trace depth', () => {
  assert.match(output, /128\/128 immutable R3 IDs, work packages, bounded contexts and AT identifiers preserved/);
  assert.match(output, /55 identifier-level candidates; 68 domain-summary-only; 5 no-runtime-source findings/);
  assert.match(output, /all 128 acceptance states remain NOT_VERIFIED/);
  assert.match(output, /not business acceptance or requirement completion/);
});

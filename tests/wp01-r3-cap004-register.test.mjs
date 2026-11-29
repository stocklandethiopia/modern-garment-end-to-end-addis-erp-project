import test from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';

const output = execFileSync('node', ['scripts/verify-wp01-r3-cap004-register.mjs'], {
  encoding: 'utf8',
});

test('CAP-004 candidate register preserves all 128 R3 identities and source status', () => {
  assert.match(output, /R3 source records: 128; candidate rows: 128/);
  assert.match(output, /123 partial candidates; 5 no-runtime-source findings/);
  assert.match(output, /all 128 canonical R3 implementation states remain not_started/);
  assert.match(output, /all acceptance states remain NOT_VERIFIED/);
});

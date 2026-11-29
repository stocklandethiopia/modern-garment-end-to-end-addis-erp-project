import test from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
const output=execFileSync('node',['scripts/verify-wp01-r3-gar-semantic-review.mjs'],{encoding:'utf8'});
test('CAP-002 semantic review preserves all source identities and full-text evidence',()=>{
 assert.match(output,/Reviewed 231\/231 candidate edges/);
 assert.match(output,/230 supported associations; 1 rejected false association/);
 assert.match(output,/PER-001 mapped to PROD-WP10-007/);
 assert.match(output,/GAR-OPS-007 mapped to PROD-WP10-005/);
 assert.match(output,/all 128 implementation statuses remain not_started/);
});

test('CAP-004 candidate register preserves all immutable R3 identities and explicit evidence state', () => {
 const cap004=execFileSync('node',['scripts/verify-wp01-r3-cap004-register.mjs'],{encoding:'utf8'});
 assert.match(cap004,/R3 source records: 128; candidate rows: 128/);
 assert.match(cap004,/123 partial candidates; 5 no-runtime-source findings/);
 assert.match(cap004,/all 128 canonical R3 implementation states remain not_started/);
 assert.match(cap004,/all acceptance states remain NOT_VERIFIED/);
});

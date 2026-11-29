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

import test from 'node:test';
import assert from 'node:assert/strict';
import { EXPECTED_GATE_IDS, validateManifest, validateRelease } from '../scripts/verify-release-evidence.mjs';

function validManifest() {
  return {
    schemaVersion: 1,
    project: 'Modern Garment End-to-End Addis ERP',
    release: { tag: 'v1.0.0', title: 'v1.0.0', candidateCommit: 'a'.repeat(40) },
    requiredGateCount: 12,
    gates: EXPECTED_GATE_IDS.map((id) => ({
      id,
      title: id,
      status: id === 'AT-REL-001' ? 'AUTO' : 'PASS',
      evidenceRef: id === 'AT-REL-001' ? 'release-run' : 'artifact://evidence',
      verifiedCommit: id === 'AT-REL-001' ? null : 'a'.repeat(40),
      evidenceSha256: id === 'AT-REL-001' ? null : 'b'.repeat(64),
      reviewer: ['AT-REL-005', 'AT-REL-011', 'AT-REL-012'].includes(id) ? 'reviewer@example.invalid' : null,
      reviewedAt: ['AT-REL-005', 'AT-REL-011', 'AT-REL-012'].includes(id) ? '2026-11-29T12:00:00Z' : null,
    })),
  };
}

test('the required gate register contains exactly AT-REL-001 through AT-REL-012', () => {
  assert.equal(EXPECTED_GATE_IDS.length, 12);
  assert.deepEqual(validateManifest(validManifest()), []);
});

test('rejects a missing release gate', () => {
  const manifest = validManifest();
  manifest.gates.pop();
  assert.ok(validateManifest(manifest).some((error) => error.includes('exactly 12')));
});

test('rejects duplicate release gate IDs', () => {
  const manifest = validManifest();
  manifest.gates[1].id = 'AT-REL-001';
  assert.ok(validateManifest(manifest).some((error) => error.includes('Duplicate')));
});

test('rejects unknown release gate IDs', () => {
  const manifest = validManifest();
  manifest.gates[1].id = 'AT-REL-099';
  assert.ok(validateManifest(manifest).some((error) => error.includes('Unknown gate')));
});

test('rejects PASS gates without immutable evidence digest and commit', () => {
  const manifest = validManifest();
  manifest.gates[1].evidenceSha256 = null;
  manifest.gates[1].verifiedCommit = null;
  const errors = validateManifest(manifest);
  assert.ok(errors.some((error) => error.includes('evidenceSha256')));
  assert.ok(errors.some((error) => error.includes('verifiedCommit')));
});

test('requires independent human approval metadata for statutory/customer/release gates', () => {
  const manifest = validManifest();
  manifest.gates.find((gate) => gate.id === 'AT-REL-005').reviewer = null;
  assert.ok(validateManifest(manifest).some((error) => error.includes('human approval requires reviewer')));
});

test('does not accept a pending release gate even when CI passed', () => {
  const manifest = validManifest();
  manifest.gates.find((gate) => gate.id === 'AT-REL-008').status = 'NOT_RUN';
  const errors = validateRelease(manifest, { tag: 'v1.0.0', commit: 'a'.repeat(40), ciVerified: true });
  assert.ok(errors.some((error) => error.includes('AT-REL-008 is NOT_RUN')));
});

test('requires exact tag commit and successful exact-tag CI', () => {
  const manifest = validManifest();
  assert.ok(validateRelease(manifest, { tag: 'v1.0.0', commit: 'c'.repeat(40), ciVerified: false }).length > 0);
});

test('rejects invalid semantic release tag', () => {
  const manifest = validManifest();
  assert.ok(validateRelease(manifest, { tag: 'latest', commit: 'a'.repeat(40), ciVerified: true }).some((error) => error.includes('Release tag')));
});

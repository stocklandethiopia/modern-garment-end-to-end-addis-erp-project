#!/usr/bin/env node

import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';
import { execFileSync } from 'node:child_process';

export const EXPECTED_GATE_IDS = Object.freeze([
  'AT-REL-001', 'AT-REL-002', 'AT-REL-003', 'AT-REL-004',
  'AT-REL-005', 'AT-REL-006', 'AT-REL-007', 'AT-REL-008',
  'AT-REL-009', 'AT-REL-010', 'AT-REL-011', 'AT-REL-012',
]);

const HUMAN_APPROVAL_GATES = new Set(['AT-REL-005', 'AT-REL-011', 'AT-REL-012']);
const SHA_PATTERN = /^[0-9a-f]{40}$/;
const HASH_PATTERN = /^[0-9a-f]{64}$/;
const TAG_PATTERN = /^v[0-9]+\.[0-9]+\.[0-9]+(?:-[0-9A-Za-z.-]+)?$/;

function nonBlank(value) {
  return typeof value === 'string' && value.trim().length > 0;
}

export function validateManifest(manifest) {
  const errors = [];
  if (!manifest || typeof manifest !== 'object' || Array.isArray(manifest)) {
    return ['Manifest root must be a JSON object.'];
  }
  if (manifest.schemaVersion !== 1) errors.push('schemaVersion must equal 1.');
  if (!nonBlank(manifest.project)) errors.push('project must be a non-empty string.');
  if (manifest.requiredGateCount !== EXPECTED_GATE_IDS.length) {
    errors.push(`requiredGateCount must equal ${EXPECTED_GATE_IDS.length}.`);
  }
  if (!manifest.release || typeof manifest.release !== 'object' || Array.isArray(manifest.release)) {
    errors.push('release must be an object.');
  }
  if (!Array.isArray(manifest.gates)) {
    errors.push('gates must be an array.');
    return errors;
  }
  if (manifest.gates.length !== EXPECTED_GATE_IDS.length) {
    errors.push(`gates must contain exactly ${EXPECTED_GATE_IDS.length} entries.`);
  }

  const seen = new Set();
  for (const gate of manifest.gates) {
    if (!gate || typeof gate !== 'object' || Array.isArray(gate)) {
      errors.push('Each gate must be an object.');
      continue;
    }
    if (!EXPECTED_GATE_IDS.includes(gate.id)) errors.push(`Unknown gate id: ${String(gate.id)}.`);
    if (seen.has(gate.id)) errors.push(`Duplicate gate id: ${gate.id}.`);
    seen.add(gate.id);
    if (!nonBlank(gate.title)) errors.push(`${gate.id}: title is required.`);
    if (!['AUTO', 'NOT_RUN', 'PASS', 'FAIL'].includes(gate.status)) {
      errors.push(`${gate.id}: unsupported status ${String(gate.status)}.`);
    }
    if (gate.status === 'PASS') {
      if (!nonBlank(gate.evidenceRef)) errors.push(`${gate.id}: PASS requires evidenceRef.`);
      if (!SHA_PATTERN.test(gate.verifiedCommit ?? '')) errors.push(`${gate.id}: PASS requires a 40-character verifiedCommit.`);
      if (!HASH_PATTERN.test(gate.evidenceSha256 ?? '')) errors.push(`${gate.id}: PASS requires a 64-character evidenceSha256.`);
      if (HUMAN_APPROVAL_GATES.has(gate.id)) {
        if (!nonBlank(gate.reviewer)) errors.push(`${gate.id}: human approval requires reviewer.`);
        if (!nonBlank(gate.reviewedAt) || Number.isNaN(Date.parse(gate.reviewedAt))) {
          errors.push(`${gate.id}: human approval requires a valid reviewedAt timestamp.`);
        }
      }
    }
    if (gate.status === 'AUTO' && gate.id !== 'AT-REL-001') {
      errors.push(`${gate.id}: AUTO is reserved for AT-REL-001, which the release workflow verifies itself.`);
    }
    if (gate.id === 'AT-REL-001' && gate.status !== 'AUTO') {
      // CI evidence is re-run for the exact tag commit, rather than trusted from a stale manifest.
      errors.push('AT-REL-001 must remain AUTO and be supplied by the release workflow.');
    }
  }

  for (const id of EXPECTED_GATE_IDS) if (!seen.has(id)) errors.push(`Missing gate id: ${id}.`);
  return errors;
}

function parseArgs(argv) {
  const args = new Map();
  for (let i = 0; i < argv.length; i += 1) {
    const arg = argv[i];
    if (arg === '--check-schema' || arg === '--ci-verified') {
      args.set(arg, true);
    } else if (arg.startsWith('--')) {
      const value = argv[i + 1];
      if (!value || value.startsWith('--')) throw new Error(`Missing value for ${arg}.`);
      args.set(arg, value);
      i += 1;
    } else {
      throw new Error(`Unexpected argument: ${arg}`);
    }
  }
  return args;
}

function verifyAncestor(ancestor, commit) {
  try {
    execFileSync('git', ['merge-base', '--is-ancestor', ancestor, commit], { stdio: 'ignore' });
    return true;
  } catch {
    return false;
  }
}

export function validateRelease(manifest, { tag, commit, ciVerified }) {
  const errors = validateManifest(manifest);
  if (!TAG_PATTERN.test(tag ?? '')) errors.push('Release tag must match vMAJOR.MINOR.PATCH[-prerelease].');
  if (!SHA_PATTERN.test(commit ?? '')) errors.push('Release commit must be a full 40-character Git SHA.');
  if (!ciVerified) errors.push('Exact-tag ERP CI and combined WP verification have not both passed.');
  if (manifest?.release?.tag !== tag) errors.push('Manifest release.tag must equal the requested tag.');
  if (manifest?.release?.title !== tag) errors.push('Manifest release.title must equal the requested tag.');
  const candidateCommit = manifest?.release?.candidateCommit;
  if (!SHA_PATTERN.test(candidateCommit ?? '')) {
    errors.push('Manifest release.candidateCommit must identify the fully tested source candidate.');
  } else if (SHA_PATTERN.test(commit ?? '') && !verifyAncestor(candidateCommit, commit)) {
    errors.push('Manifest release.candidateCommit must be an ancestor of the exact release commit.');
  }

  for (const gate of manifest?.gates ?? []) {
    if (gate?.id === 'AT-REL-001') {
      if (gate.status !== 'AUTO') errors.push('AT-REL-001 must be AUTO and verified by this tag run.');
      continue;
    }
    if (gate?.status !== 'PASS') {
      errors.push(`${gate?.id ?? 'Unknown gate'} is ${gate?.status ?? 'missing'}; release requires PASS.`);
      continue;
    }
    if (gate.verifiedCommit && SHA_PATTERN.test(gate.verifiedCommit) && SHA_PATTERN.test(commit ?? '')) {
      if (!verifyAncestor(gate.verifiedCommit, commit)) {
        errors.push(`${gate.id}: evidence commit is not an ancestor of the release commit.`);
      }
    }
  }
  return errors;
}

function loadManifest() {
  const root = dirname(fileURLToPath(import.meta.url));
  const path = resolve(root, '../docs/release/release-evidence-manifest.json');
  return JSON.parse(readFileSync(path, 'utf8'));
}

function main() {
  try {
    const args = parseArgs(process.argv.slice(2));
    const manifest = loadManifest();
    if (args.has('--check-schema')) {
      const errors = validateManifest(manifest);
      if (errors.length) throw new Error(errors.join('\n'));
      process.stdout.write('Release evidence manifest schema PASS (gate status is not being approved).\n');
      return;
    }
    if (args.get('--verify-release') !== 'true') {
      throw new Error('Use --check-schema or --verify-release true --tag <tag> --commit <sha> --ci-verified.');
    }
    const errors = validateRelease(manifest, {
      tag: args.get('--tag'),
      commit: args.get('--commit'),
      ciVerified: args.has('--ci-verified'),
    });
    if (errors.length) throw new Error(errors.join('\n'));
    process.stdout.write(`Release evidence PASS for ${args.get('--tag')} at ${args.get('--commit')}.\n`);
  } catch (error) {
    process.stderr.write(`Release evidence validation FAILED: ${error.message}\n`);
    process.exitCode = 1;
  }
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) main();

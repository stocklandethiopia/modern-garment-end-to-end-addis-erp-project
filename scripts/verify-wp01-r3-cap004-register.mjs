#!/usr/bin/env node

import fs from 'node:fs';
import path from 'node:path';

const root = process.cwd();
const r3Root = process.env.WP01_R3_ROOT ?? '/tmp/wp01-r3-source/wp01-r2-release/package';
const sourcePath = path.join(r3Root, 'docs/requirements/canonical-requirements.json');
const registerPath = path.join(root, 'docs/requirements/wp01-r3-cap004-candidate-register-2026-11-30.csv');

function fail(message) {
  console.error('FAIL WP-01 CAP-004 candidate register: ' + message);
  process.exit(1);
}

function parseCsv(source) {
  const rows = [];
  let row = [];
  let field = '';
  let quoted = false;

  for (let i = 0; i < source.length; i += 1) {
    const char = source[i];
    if (quoted) {
      if (char === '"' && source[i + 1] === '"') {
        field += '"';
        i += 1;
      } else if (char === '"') {
        quoted = false;
      } else {
        field += char;
      }
    } else if (char === '"' && field.length === 0) {
      quoted = true;
    } else if (char === ',') {
      row.push(field);
      field = '';
    } else if (char === '\n') {
      row.push(field.replace(/\r$/, ''));
      if (row.some(value => value.length > 0)) rows.push(row);
      row = [];
      field = '';
    } else {
      field += char;
    }
  }

  if (quoted) fail('candidate register contains an unterminated quoted field');
  if (field.length > 0 || row.length > 0) {
    row.push(field.replace(/\r$/, ''));
    if (row.some(value => value.length > 0)) rows.push(row);
  }
  return rows;
}

for (const file of [sourcePath, registerPath]) {
  if (!fs.existsSync(file)) fail('missing required evidence file: ' + file);
}

const source = JSON.parse(fs.readFileSync(sourcePath, 'utf8'));
if (!Array.isArray(source) || source.length !== 128) {
  fail('expected 128 canonical R3 source records');
}
const sourceById = new Map(source.map(item => [item.requirement_id, item]));
if (sourceById.size !== 128) fail('R3 source identifiers are not unique');

const parsed = parseCsv(fs.readFileSync(registerPath, 'utf8'));
const expectedHeader = [
  'requirement_id',
  'work_package',
  'bounded_context',
  'acceptance_test_id',
  'candidate_source_disposition',
  'acceptance_status',
  'canonical_implementation_status_in_source',
];
const header = parsed.shift();
if (!header || JSON.stringify(header) !== JSON.stringify(expectedHeader)) {
  fail('candidate register header does not match the controlled schema');
}
if (parsed.length !== 128) fail('expected 128 candidate rows; found ' + parsed.length);

const registerById = new Map();
const dispositionCounts = {};
const wpCounts = {};
for (const values of parsed) {
  if (values.length !== expectedHeader.length) fail('candidate row has an invalid column count');
  const item = Object.fromEntries(expectedHeader.map((key, index) => [key, values[index]]));
  const id = item.requirement_id;
  if (!id || registerById.has(id)) fail('missing or duplicate requirement ID: ' + id);
  const canonical = sourceById.get(id);
  if (!canonical) fail('candidate register contains an unknown R3 ID: ' + id);
  if (item.work_package !== canonical.work_package) fail(id + ' work-package mismatch');
  if (item.bounded_context !== canonical.bounded_context) fail(id + ' bounded-context mismatch');
  if (item.acceptance_test_id !== 'AT-' + id) fail(id + ' acceptance scenario ID mismatch');
  if (!canonical.acceptance_test?.startsWith(item.acceptance_test_id + ':')) {
    fail(id + ' acceptance scenario does not match the immutable R3 source');
  }
  if (item.canonical_implementation_status_in_source !== canonical.canonical_implementation_status
      || canonical.canonical_implementation_status !== 'not_started') {
    fail(id + ' canonical R3 implementation status has changed');
  }
  if (item.acceptance_status !== 'NOT_VERIFIED') fail(id + ' was incorrectly marked accepted');
  if (!['PARTIAL_SOURCE_CANDIDATES', 'NO_RUNTIME_SOURCE_FOUND'].includes(item.candidate_source_disposition)) {
    fail(id + ' has an unsupported candidate-source disposition');
  }
  if (item.candidate_source_disposition === 'NO_RUNTIME_SOURCE_FOUND' && !id.startsWith('MNT-')) {
    fail(id + ' is marked missing outside the inspected MNT group');
  }
  registerById.set(id, item);
  dispositionCounts[item.candidate_source_disposition] = (dispositionCounts[item.candidate_source_disposition] ?? 0) + 1;
  wpCounts[item.work_package] = (wpCounts[item.work_package] ?? 0) + 1;
}

for (const id of sourceById.keys()) {
  if (!registerById.has(id)) fail('missing source requirement: ' + id);
}
if (dispositionCounts.PARTIAL_SOURCE_CANDIDATES !== 123
    || dispositionCounts.NO_RUNTIME_SOURCE_FOUND !== 5) {
  fail('candidate-source coverage changed; expected 123 partial candidates and 5 MNT source gaps');
}
for (let i = 1; i <= 5; i += 1) {
  const missingId = 'MNT-' + String(i).padStart(3, '0');
  if (registerById.get(missingId)?.candidate_source_disposition !== 'NO_RUNTIME_SOURCE_FOUND') {
    fail('expected explicit missing-runtime-source disposition for ' + missingId);
  }
}

console.log('PASS WP-01 CAP-004 candidate register');
console.log('R3 source records: 128; candidate rows: ' + registerById.size + '; all IDs, WPs, contexts and AT IDs match.');
console.log('Candidate-source discovery: 123 partial candidates; 5 no-runtime-source findings (MNT-001–MNT-005).');
console.log('All 128 canonical R3 implementation states remain not_started; all acceptance states remain NOT_VERIFIED.');
console.log('WP distribution: ' + Object.entries(wpCounts).sort(([a], [b]) => a.localeCompare(b)).map(([wp, count]) => wp + '=' + count).join(', '));

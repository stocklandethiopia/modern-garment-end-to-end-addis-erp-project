#!/usr/bin/env node

import fs from 'node:fs';
import path from 'node:path';

const root = process.cwd();
const r3Root = process.env.WP01_R3_ROOT ?? '/tmp/wp01-r3-source/wp01-r2-release/package';
const sourcePath = path.join(r3Root, 'docs/requirements/canonical-requirements.json');
const registerPath = path.join(root, 'docs/requirements/wp01-r3-cap004-method-trace-register-2026-11-30.csv');

function fail(message) {
  console.error('FAIL WP-01 CAP-004 method trace register: ' + message);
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

  if (quoted) fail('register contains an unterminated quoted field');
  if (field.length > 0 || row.length > 0) {
    row.push(field.replace(/\r$/, ''));
    if (row.some(value => value.length > 0)) rows.push(row);
  }
  return rows;
}

for (const file of [sourcePath, registerPath]) {
  if (!fs.existsSync(file)) fail('missing evidence file: ' + file);
}

let source;
try {
  source = JSON.parse(fs.readFileSync(sourcePath, 'utf8'));
} catch (error) {
  fail('cannot read canonical R3 JSON: ' + error.message);
}
if (!Array.isArray(source) || source.length !== 128) fail('expected 128 immutable R3 source records');

const sourceById = new Map(source.map(item => [item.requirement_id, item]));
if (sourceById.size !== 128) fail('canonical R3 identifiers are not unique');

const expectedHeader = [
  'requirement_id',
  'work_package',
  'bounded_context',
  'requirement_statement',
  'primary_roles',
  'trigger',
  'workflow',
  'data_entities',
  'authorization_and_controls',
  'acceptance_test_id',
  'acceptance_test',
  'evidence_required',
  'canonical_implementation_status',
  'method_trace_document',
  'method_trace_section',
  'method_trace_depth',
  'backend_api_source_trace',
  'frontend_source_trace',
  'event_worker_integration_trace',
  'test_evidence_trace',
  'operator_runbook_trace',
  'acceptance_status',
  'trace_gap',
];

const parsed = parseCsv(fs.readFileSync(registerPath, 'utf8'));
const header = parsed.shift();
if (!header || JSON.stringify(header) !== JSON.stringify(expectedHeader)) {
  fail('register header does not match the controlled 23-column schema');
}
if (parsed.length !== 128) fail('expected 128 trace rows; found ' + parsed.length);

const idLevelPrefixes = new Set(['REG', 'PLT', 'ORG', 'IAM', 'CRM', 'INI', 'PLM', 'CST', 'IEP', 'PRC', 'MFG']);
const summaryPrefixes = new Set(['MRP', 'QLT', 'LND', 'PER', 'INV', 'DST', 'LOG', 'OMS', 'FIN', 'HRM', 'PAY', 'DWR']);
const registerById = new Map();
const depthCounts = {};

for (const values of parsed) {
  if (values.length !== expectedHeader.length) fail('trace row has an invalid column count');
  const item = Object.fromEntries(expectedHeader.map((key, index) => [key, values[index]]));
  const id = item.requirement_id;
  if (!id || registerById.has(id)) fail('missing or duplicate requirement ID: ' + id);

  const canonical = sourceById.get(id);
  if (!canonical) fail('register contains an unknown R3 identifier: ' + id);
  if (item.work_package !== canonical.work_package) fail(id + ' work-package mismatch');
  if (item.bounded_context !== canonical.bounded_context) fail(id + ' bounded-context mismatch');
  if (item.acceptance_test_id !== 'AT-' + id) fail(id + ' acceptance ID mismatch');
  if (!canonical.acceptance_test?.startsWith(item.acceptance_test_id + ':')) {
    fail(id + ' acceptance scenario does not match the immutable R3 record');
  }
  if (item.canonical_implementation_status !== canonical.canonical_implementation_status
      || canonical.canonical_implementation_status !== 'not_started') {
    fail(id + ' canonical implementation status was altered');
  }
  if (item.acceptance_status !== 'NOT_VERIFIED') fail(id + ' was incorrectly marked accepted');
  if (!item.requirement_statement || !item.primary_roles || !item.trigger || !item.workflow
      || !item.data_entities || !item.authorization_and_controls || !item.evidence_required
      || !item.method_trace_document || !item.method_trace_section || !item.trace_gap) {
    fail(id + ' is missing source decomposition or trace disposition');
  }
  const tracePath = path.join(root, item.method_trace_document);
  if (!fs.existsSync(tracePath)) fail(id + ' refers to a missing method-trace document');

  const prefix = id.split('-')[0];
  const expectedDepth = prefix === 'MNT'
    ? 'NO_RUNTIME_SOURCE_FOUND'
    : idLevelPrefixes.has(prefix)
      ? 'IDENTIFIER_LEVEL_CANDIDATE'
      : summaryPrefixes.has(prefix)
        ? 'DOMAIN_SUMMARY_ONLY'
        : null;
  if (!expectedDepth || item.method_trace_depth !== expectedDepth) {
    fail(id + ' has an unsupported or overstated method-trace depth');
  }
  if (prefix === 'MNT' && !item.backend_api_source_trace.startsWith('NOT_FOUND')) {
    fail(id + ' MNT source absence was not preserved');
  }
  registerById.set(id, item);
  depthCounts[item.method_trace_depth] = (depthCounts[item.method_trace_depth] ?? 0) + 1;
}

for (const id of sourceById.keys()) {
  if (!registerById.has(id)) fail('missing immutable R3 requirement: ' + id);
}
if (depthCounts.IDENTIFIER_LEVEL_CANDIDATE !== 55
    || depthCounts.DOMAIN_SUMMARY_ONLY !== 68
    || depthCounts.NO_RUNTIME_SOURCE_FOUND !== 5) {
  fail('trace-depth coverage changed; expected 55 identifier-level, 68 domain-summary-only, 5 no-runtime-source');
}

console.log('PASS WP-01 CAP-004 method trace register');
console.log('128/128 immutable R3 IDs, work packages, bounded contexts and AT identifiers preserved.');
console.log('Trace depth: 55 identifier-level candidates; 68 domain-summary-only; 5 no-runtime-source findings (MNT-001–005).');
console.log('All 128 implementation states remain not_started and all 128 acceptance states remain NOT_VERIFIED.');
console.log('This validator checks trace-register integrity, not business acceptance or requirement completion.');

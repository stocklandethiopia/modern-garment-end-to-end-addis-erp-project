#!/usr/bin/env node

import fs from 'node:fs';
import path from 'node:path';

const root = process.cwd();
const r3Root = process.env.WP01_R3_ROOT ?? '/tmp/wp01-r3-source/wp01-r2-release/package';
const sourcePath = path.join(r3Root, 'docs/requirements/canonical-requirements.json');
const dispositionsPath = path.join(root, 'docs/requirements/wp01-r3-requirement-dispositions-2026-11-29.csv');
const registerPath = path.join(root, 'docs/requirements/wp01-r3-cap004-method-trace-register-2026-11-30.csv');
const executionPlanPath = path.join(root, 'docs/work-packages/production-execution-plan-wp00-wp16.md');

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

  if (quoted) fail('CSV contains an unterminated quoted field');
  if (field.length > 0 || row.length > 0) {
    row.push(field.replace(/\r$/, ''));
    if (row.some(value => value.length > 0)) rows.push(row);
  }
  return rows;
}

for (const file of [sourcePath, dispositionsPath, registerPath, executionPlanPath]) {
  if (!fs.existsSync(file)) fail('missing evidence file: ' + file);
}

let canonical;
try {
  canonical = JSON.parse(fs.readFileSync(sourcePath, 'utf8'));
} catch (error) {
  fail('cannot read canonical R3 JSON: ' + error.message);
}
if (!Array.isArray(canonical) || canonical.length !== 128) fail('expected 128 immutable R3 source records');

const canonicalById = new Map(canonical.map(item => [item.requirement_id, item]));
if (canonicalById.size !== 128) fail('canonical R3 identifiers are not unique');

const dispositionRows = parseCsv(fs.readFileSync(dispositionsPath, 'utf8'));
const dispositionHeader = dispositionRows.shift();
if (!dispositionHeader) fail('source disposition file has no header');
const dispositionById = new Map();
for (const values of dispositionRows) {
  if (values.length !== dispositionHeader.length) fail('source disposition row has invalid column count');
  const item = Object.fromEntries(dispositionHeader.map((key, index) => [key, values[index]]));
  if (!item.r3_requirement_id || dispositionById.has(item.r3_requirement_id)) {
    fail('source disposition register has a missing or duplicate requirement ID');
  }
  dispositionById.set(item.r3_requirement_id, item);
}
if (dispositionById.size !== 128) fail('expected 128 source disposition rows');

const expectedHeader = [
  'requirement_id','work_package','bounded_context','requirement_statement','primary_roles','trigger',
  'workflow','data_entities','authorization_and_controls','acceptance_test_id','acceptance_test',
  'evidence_required','canonical_implementation_status','supported_legacy_gar_ids',
  'rejected_candidate_legacy_gar_ids','r3_disposition','disposition_rationale','required_follow_up',
  'reviewer','review_date','mapped_execution_task_id','task_mapping_evidence','method_trace_document',
  'method_trace_section','method_trace_depth','backend_api_source_trace','frontend_source_trace',
  'event_worker_integration_trace','test_evidence_trace','operator_runbook_trace','acceptance_status','trace_gap',
];

const sourceFieldPairs = [
  ['work_package','r3_work_package'],
  ['bounded_context','r3_bounded_context'],
  ['requirement_statement','r3_requirement'],
  ['primary_roles','r3_primary_roles'],
  ['trigger','r3_trigger'],
  ['workflow','r3_workflow'],
  ['data_entities','r3_data_entities'],
  ['authorization_and_controls','r3_authorization_and_controls'],
  ['acceptance_test_id','r3_acceptance_scenario_id'],
  ['acceptance_test','r3_acceptance_test'],
  ['evidence_required','r3_evidence_required'],
  ['canonical_implementation_status','r3_implementation_status'],
  ['supported_legacy_gar_ids','supported_legacy_gar_ids'],
  ['rejected_candidate_legacy_gar_ids','rejected_candidate_legacy_gar_ids'],
  ['r3_disposition','r3_disposition'],
  ['disposition_rationale','disposition_rationale'],
  ['required_follow_up','required_follow_up'],
  ['reviewer','reviewer'],
  ['review_date','review_date'],
  ['mapped_execution_task_id','mapped_execution_task_id'],
  ['task_mapping_evidence','task_mapping_evidence'],
];

const parsed = parseCsv(fs.readFileSync(registerPath, 'utf8'));
const header = parsed.shift();
if (!header || JSON.stringify(header) !== JSON.stringify(expectedHeader)) {
  fail('register header does not match the controlled 32-column schema');
}
if (parsed.length !== 128) fail('expected 128 trace rows; found ' + parsed.length);

const idLevelPrefixes = new Set(['REG','PLT','ORG','IAM','CRM','INI','PLM','CST','IEP','PRC','MFG']);
const summaryPrefixes = new Set(['MRP','QLT','LND','PER','INV','DST','LOG','OMS','FIN','HRM','PAY','DWR']);
const registerById = new Map();
const depthCounts = {};

for (const values of parsed) {
  if (values.length !== expectedHeader.length) fail('trace row has an invalid column count');
  const item = Object.fromEntries(expectedHeader.map((key, index) => [key, values[index]]));
  const id = item.requirement_id;
  if (!id || registerById.has(id)) fail('missing or duplicate requirement ID: ' + id);

  const sourceRecord = canonicalById.get(id);
  if (!sourceRecord) fail('register contains an unknown R3 identifier: ' + id);
  const disposition = dispositionById.get(id);
  if (!disposition) fail('register identifier absent from source disposition file: ' + id);

  for (const [registerField, sourceField] of sourceFieldPairs) {
    if (item[registerField] !== disposition[sourceField]) fail(id + ' source-field drift: ' + registerField);
  }

  if (item.work_package !== sourceRecord.work_package) fail(id + ' immutable R3 work-package mismatch');
  if (item.bounded_context !== sourceRecord.bounded_context) fail(id + ' immutable R3 bounded-context mismatch');
  if (item.acceptance_test_id !== 'AT-' + id) fail(id + ' acceptance ID mismatch');
  if (!sourceRecord.acceptance_test?.startsWith(item.acceptance_test_id + ':')) {
    fail(id + ' acceptance scenario does not match the immutable R3 record');
  }
  if (item.canonical_implementation_status !== sourceRecord.canonical_implementation_status
      || sourceRecord.canonical_implementation_status !== 'not_started') {
    fail(id + ' canonical implementation status was altered');
  }
  if (item.acceptance_status !== 'NOT_VERIFIED') fail(id + ' was incorrectly marked accepted');
  if (!item.method_trace_document || !item.method_trace_section || !item.trace_gap
      || !item.backend_api_source_trace || !item.frontend_source_trace
      || !item.event_worker_integration_trace || !item.test_evidence_trace
      || !item.operator_runbook_trace) {
    fail(id + ' is missing a trace disposition');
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

for (const id of canonicalById.keys()) {
  if (!registerById.has(id)) fail('missing immutable R3 requirement: ' + id);
}

// The two R3-only additions have no legacy GAR predecessor. Keep their
// approved execution ownership explicit without requiring task mappings
// for every linked R3 requirement.
const executionPlan = fs.readFileSync(executionPlanPath, 'utf8');
const plannedTaskIds = new Set(executionPlan.match(/\\bPROD-WP\\d{2}-\\d{3}\\b/g) ?? []);
for (const [id, taskId] of [
  ['PLT-002', 'PROD-WP03-001'],
  ['DWR-006', 'PROD-WP15-008'],
]) {
  const item = registerById.get(id);
  if (item.mapped_execution_task_id !== taskId || !item.task_mapping_evidence.trim()) {
    fail(id + ' must retain its dedicated approved execution-task mapping');
  }
  if (!plannedTaskIds.has(taskId)) {
    fail(id + ' maps to a task ID absent from the approved execution plan: ' + taskId);
  }
}

if (depthCounts.IDENTIFIER_LEVEL_CANDIDATE !== 55
    || depthCounts.DOMAIN_SUMMARY_ONLY !== 68
    || depthCounts.NO_RUNTIME_SOURCE_FOUND !== 5) {
  fail('trace-depth coverage changed; expected 55 identifier-level, 68 domain-summary-only, 5 no-runtime-source');
}

console.log('PASS WP-01 CAP-004 method trace register');
console.log('128/128 immutable R3 IDs, 21 copied source fields, WPs, bounded contexts and AT identifiers preserved.');
console.log('Trace depth: 55 identifier-level candidates; 68 domain-summary-only; 5 no-runtime-source findings (MNT-001–005).');
console.log('All GAR dispositions, rationales, follow-ups, reviewers and mapped task evidence match the source disposition file.');
console.log('Both R3-only additions (PLT-002 and DWR-006) map to their approved WP-03/WP-15 execution tasks.');
console.log('All 128 implementation states remain not_started and all 128 acceptance states remain NOT_VERIFIED.');
console.log('This validator checks trace-register integrity, not business acceptance or requirement completion.');

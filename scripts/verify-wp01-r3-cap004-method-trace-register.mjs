#!/usr/bin/env node

import fs from 'node:fs';
import path from 'node:path';
import { validateRequirementExceptionScenarios } from './wp01-r3-exception-scenarios.mjs';
import { validateNfrEvidenceOwnerCell } from './wp01-nfr-evidence.mjs';
import {
  findMissingTraceSourcePaths,
  hasRequiredSupportingTasks,
  isCompletionRuntimeDisposition,
  SOURCE_TO_RUNTIME_TRACE_FIELDS,
  TRACE_SOURCE_ROOTS,
} from './wp01-cap004-trace-integrity.mjs';

const root = process.cwd();
const r3Root = process.env.WP01_R3_ROOT ?? '/tmp/wp01-r3-source/wp01-r2-release/package';
const sourcePath = path.join(r3Root, 'docs/requirements/canonical-requirements.json');
const dispositionsPath = path.join(root, 'docs/requirements/wp01-r3-requirement-dispositions-2026-11-29.csv');
const registerPath = path.join(root, 'docs/requirements/wp01-r3-cap004-method-trace-register-2026-11-30.csv');
const executionPlanPath = path.join(root, 'docs/work-packages/production-execution-plan-wp00-wp16.md');
const decompositionPath = path.join(root, 'docs/requirements/wp01-r3-requirement-decomposition-2026-12-02.csv');
const runtimeMatrixPath = path.join(root, 'docs/requirements/wp01-r3-cap004-source-to-runtime-matrix-2026-12-02.csv');
const nfrCataloguePath = path.join(root, 'docs/requirements/wp01-nfr-engineering-qualification-2026-12-02.md');

function fail(message) {
  console.error('FAIL WP-01 CAP-004 method trace register: ' + message);
  process.exit(1);
}

function createRepositorySourceLookup(repositoryRoot) {
  const files = new Set();
  const pathsByBasename = new Map();
  const ignoredDirectories = new Set(['.git', 'node_modules', 'vendor', 'dist', 'coverage', 'storage']);

  function visit(directory) {
    for (const entry of fs.readdirSync(directory, { withFileTypes: true })) {
      if (entry.isSymbolicLink()) continue;

      const absolutePath = path.join(directory, entry.name);
      if (entry.isDirectory()) {
        if (!ignoredDirectories.has(entry.name)) visit(absolutePath);
        continue;
      }
      if (!entry.isFile()) continue;

      const relativePath = path.relative(repositoryRoot, absolutePath).split(path.sep).join('/');
      files.add(relativePath);
      const matches = pathsByBasename.get(entry.name) ?? [];
      matches.push(relativePath);
      pathsByBasename.set(entry.name, matches);
    }
  }

  for (const sourceRoot of TRACE_SOURCE_ROOTS) {
    const absoluteRoot = path.join(repositoryRoot, sourceRoot);
    if (fs.existsSync(absoluteRoot)) visit(absoluteRoot);
  }

  const lookup = (sourcePath) => files.has(sourcePath);
  lookup.resolveBasename = (basename) => pathsByBasename.get(basename) ?? [];
  return lookup;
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

for (const file of [sourcePath, dispositionsPath, registerPath, executionPlanPath, decompositionPath, runtimeMatrixPath, nfrCataloguePath]) {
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
  'api_route_source_trace','migration_schema_source_trace','frontend_route_component_source_trace','runtime_trace_disposition',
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
  fail('method-trace register header does not match the controlled 36-column schema');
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
      || !item.operator_runbook_trace || !item.api_route_source_trace
      || !item.migration_schema_source_trace || !item.frontend_route_component_source_trace
      || !item.runtime_trace_disposition) {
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
if (depthCounts.IDENTIFIER_LEVEL_CANDIDATE !== 55
    || depthCounts.DOMAIN_SUMMARY_ONLY !== 68
    || depthCounts.NO_RUNTIME_SOURCE_FOUND !== 5) {
  fail('trace-depth coverage changed; expected 55 identifier-level, 68 domain-summary-only, 5 no-runtime-source');
}

const executionPlan = fs.readFileSync(executionPlanPath, 'utf8');
const executionTaskIds = new Set([...executionPlan.matchAll(/PROD-WP[0-9]{2}-[0-9]{3}/g)].map(match => match[0]));
const executionTaskTitles = new Map(
  [...executionPlan.matchAll(/[*]{2}PROD-WP([0-9]{2})-([0-9]{3}) — (.+?)[.][*]{2}/g)]
    .map(match => [`PROD-WP${match[1]}-${match[2]}`, match[3]]),
);
if (executionTaskIds.size !== 126 || executionTaskTitles.size !== 126) {
  fail('expected 126 uniquely identified existing PROD-WP task IDs and titles in the governing execution plan');
}

const expectedDecompositionHeader = [
  'requirement_id', 'work_package', 'bounded_context', 'requirement_statement', 'primary_roles', 'accountable_domain_role', 'accountability_basis', 'trigger', 'preconditions', 'workflow_and_state_transitions', 'data_entities', 'outputs_and_evidence', 'exception_and_recovery_paths', 'authorization_and_controls', 'primary_execution_task_id', 'primary_task_title', 'supporting_execution_task_ids', 'downstream_consumers', 'mapping_scope', 'mapping_rationale', 'acceptance_test_id', 'acceptance_test', 'evidence_required', 'method_trace_document', 'method_trace_section', 'method_trace_depth', 'backend_api_source_trace', 'frontend_source_trace', 'event_worker_integration_trace', 'test_evidence_trace', 'operator_runbook_trace', 'trace_gap', 'legacy_gar_role_refs', 'source_disposition', 'canonical_implementation_status', 'decomposition_status',
  'api_route_source_trace', 'migration_schema_source_trace', 'frontend_route_component_source_trace', 'runtime_trace_disposition'
];
const decompositionRows = parseCsv(fs.readFileSync(decompositionPath, 'utf8'));
const decompositionHeader = decompositionRows.shift();
if (!decompositionHeader || JSON.stringify(decompositionHeader) !== JSON.stringify(expectedDecompositionHeader)) {
  fail('decomposition header does not match the committed controlled 40-column schema');
}
if (decompositionRows.length !== 128) fail('expected 128 requirement decomposition rows; found ' + decompositionRows.length);
const decompositionById = new Map();
const mappingScopeCounts = {};
const repositorySourceLookup = createRepositorySourceLookup(root);
for (const values of decompositionRows) {
  if (values.length !== decompositionHeader.length) fail('decomposition row has an invalid column count');
  const item = Object.fromEntries(decompositionHeader.map((key, index) => [key, values[index]]));
  const id = item.requirement_id;
  if (!id || decompositionById.has(id) || !registerById.has(id)) fail('decomposition has a missing, duplicate or unknown R3 ID: ' + id);
  const trace = registerById.get(id);
  if (item.work_package !== trace.work_package
      || item.bounded_context !== trace.bounded_context
      || item.requirement_statement !== trace.requirement_statement
      || item.primary_roles !== trace.primary_roles
      || item.trigger !== trace.trigger
      || item.workflow_and_state_transitions !== trace.workflow
      || item.data_entities !== trace.data_entities
      || item.authorization_and_controls !== trace.authorization_and_controls
      || item.acceptance_test_id !== trace.acceptance_test_id
      || item.acceptance_test !== trace.acceptance_test
      || item.evidence_required !== trace.evidence_required
      || item.method_trace_document !== trace.method_trace_document
      || item.method_trace_section !== trace.method_trace_section
      || item.method_trace_depth !== trace.method_trace_depth
      || item.backend_api_source_trace !== trace.backend_api_source_trace
      || item.frontend_source_trace !== trace.frontend_source_trace
      || item.event_worker_integration_trace !== trace.event_worker_integration_trace
      || item.test_evidence_trace !== trace.test_evidence_trace
      || item.operator_runbook_trace !== trace.operator_runbook_trace
      || item.trace_gap !== trace.trace_gap
      || item.api_route_source_trace !== trace.api_route_source_trace
      || item.migration_schema_source_trace !== trace.migration_schema_source_trace
      || item.frontend_route_component_source_trace !== trace.frontend_route_component_source_trace
      || item.runtime_trace_disposition !== trace.runtime_trace_disposition
      || item.canonical_implementation_status !== trace.canonical_implementation_status
      || item.source_disposition !== trace.r3_disposition) {
    fail(id + ' decomposition has drifted from the controlled R3 method trace');
  }
  if (item.primary_execution_task_id !== trace.mapped_execution_task_id) {
    fail(id + ' primary task differs from the disposition/method trace task mapping');
  }
  if (!executionTaskIds.has(item.primary_execution_task_id)) {
    fail(id + ' primary execution task is absent from the 126-task plan');
  }
  if (item.primary_task_title !== executionTaskTitles.get(item.primary_execution_task_id)) {
    fail(id + ' primary execution task title does not match the governing plan');
  }
  for (const traceField of [
    'backend_api_source_trace','frontend_source_trace','event_worker_integration_trace',
    'test_evidence_trace','operator_runbook_trace','trace_gap','api_route_source_trace',
    'migration_schema_source_trace','frontend_route_component_source_trace','runtime_trace_disposition',
  ]) {
    if (!item[traceField] || !item[traceField].trim()) fail(id + ' lacks explicit source-to-runtime trace disposition: ' + traceField);
  }
  const requiredDecompositionFields = [
    'primary_roles','accountable_domain_role','accountability_basis','trigger','preconditions',
    'workflow_and_state_transitions','data_entities','outputs_and_evidence',
    'exception_and_recovery_paths','authorization_and_controls','downstream_consumers',
    'mapping_rationale','acceptance_test_id','acceptance_test','evidence_required',
  ];
  for (const field of requiredDecompositionFields) {
    if (!item[field] || !item[field].trim()) fail(id + ' lacks requirement-level decomposition evidence: ' + field);
  }
  const exceptionScenarios = validateRequirementExceptionScenarios(item.exception_and_recovery_paths, id);
  if (!exceptionScenarios.valid) fail(id + ' exception scenario catalogue is incomplete: ' + exceptionScenarios.errors.join('; '));
  const supporting = item.supporting_execution_task_ids
    ? item.supporting_execution_task_ids.split(';').filter(Boolean)
    : [];
  if (new Set(supporting).size !== supporting.length) fail(id + ' contains duplicate supporting task IDs');
  for (const taskId of supporting) {
    if (!executionTaskIds.has(taskId)) fail(id + ' supporting task is absent from the plan: ' + taskId);
    if (taskId === item.primary_execution_task_id) fail(id + ' repeats its primary task as a supporting task');
  }
  const owningPrefix = 'PROD-' + item.work_package.replace('-', '') + '-';
  const expectedScope = item.primary_execution_task_id.startsWith(owningPrefix)
    ? 'PRIMARY_TASK_IN_OWNING_WP'
    : 'CROSS_WP_PRIMARY_TASK_WITH_EXPLICIT_DEPENDENCIES';
  if (item.mapping_scope !== expectedScope) fail(id + ' has an incorrect in-WP/cross-WP mapping classification');
  if (!hasRequiredSupportingTasks(item.mapping_scope, supporting)) {
    fail(id + ' cross-WP primary mapping must declare at least one supporting execution task dependency');
  }
  mappingScopeCounts[item.mapping_scope] = (mappingScopeCounts[item.mapping_scope] ?? 0) + 1;
  if (item.decomposition_status !== 'R3_DECOMPOSED_WITH_LEGACY_DOMAIN_ACCOUNTABILITY_REFERENCE'
      && item.decomposition_status !== 'R3_ADDITION_OR_NO_GAR_LINK_ACCOUNTABILITY_ASSIGNED') {
    fail(id + ' has an unknown decomposition status');
  }
  if (item.canonical_implementation_status !== 'not_started') fail(id + ' implementation status was changed by decomposition');
// Validate every concrete source file named by a runtime trace, including worker and runbook fields.
  // Explicit NOT_FOUND / no-source dispositions remain legitimate gap evidence.
  for (const traceField of SOURCE_TO_RUNTIME_TRACE_FIELDS) {
    const missingPaths = findMissingTraceSourcePaths(
      item[traceField],
      repositorySourceLookup,
    );
    for (const sourcePath of missingPaths) {
      fail(id + ' ' + traceField + ' references a source path absent from this exact commit: ' + sourcePath);
    }
  }
  if (isCompletionRuntimeDisposition(item.runtime_trace_disposition)) {
    fail(id + ' runtime trace incorrectly claims acceptance/completion');
  }
  decompositionById.set(id, item);
}
for (const id of registerById.keys()) {
  if (!decompositionById.has(id)) fail('decomposition is missing immutable R3 requirement: ' + id);
}
if (mappingScopeCounts.PRIMARY_TASK_IN_OWNING_WP !== 110
    || mappingScopeCounts.CROSS_WP_PRIMARY_TASK_WITH_EXPLICIT_DEPENDENCIES !== 18) {
  fail('expected 110 owning-WP primary mappings and 18 explicit cross-WP primary mappings');
}

const expectedRuntimeMatrixHeader = ["requirement_id","work_package","bounded_context","primary_execution_task_id","primary_task_title","supporting_execution_task_ids","acceptance_test_id","method_trace_depth","backend_api_source_trace","api_route_source_trace","migration_schema_source_trace","frontend_route_component_source_trace","event_worker_integration_trace","test_evidence_trace","operator_runbook_trace","trace_gap","runtime_trace_disposition","canonical_implementation_status"];
const matrixRows = parseCsv(fs.readFileSync(runtimeMatrixPath, 'utf8'));
const matrixHeader = matrixRows.shift();
if (!matrixHeader || JSON.stringify(matrixHeader) !== JSON.stringify(expectedRuntimeMatrixHeader)) {
  fail('source-to-runtime matrix does not match the controlled runtime-projection schema');
}
if (matrixRows.length !== 128) fail('source-to-runtime matrix must contain exactly 128 R3 rows');
const matrixById = new Map();
for (const values of matrixRows) {
  if (values.length !== expectedRuntimeMatrixHeader.length) fail('source-to-runtime matrix row has an invalid column count');
  const item = Object.fromEntries(expectedRuntimeMatrixHeader.map((key, index) => [key, values[index]]));
  const id = item.requirement_id;
  if (!id || matrixById.has(id)) fail('source-to-runtime matrix has a missing or duplicate R3 ID: ' + id);
  const decomposition = decompositionById.get(id);
  if (!decomposition) fail('source-to-runtime matrix contains an unknown R3 ID: ' + id);
  for (const key of expectedRuntimeMatrixHeader) {
    if (item[key] !== decomposition[key]) fail(id + ' source-to-runtime matrix drift: ' + key);
  }
  if (!item.primary_execution_task_id || !item.backend_api_source_trace || !item.api_route_source_trace
      || !item.migration_schema_source_trace || !item.frontend_route_component_source_trace
      || !item.event_worker_integration_trace || !item.test_evidence_trace
      || !item.operator_runbook_trace || !item.trace_gap || !item.runtime_trace_disposition) {
    fail(id + ' source-to-runtime row lacks an explicit implementation or gap disposition');
  }
  matrixById.set(id, item);
}
for (const id of decompositionById.keys()) {
  if (!matrixById.has(id)) fail('source-to-runtime matrix is missing R3 requirement: ' + id);
}
const nfrSource = fs.readFileSync(nfrCataloguePath, 'utf8');
const nfrLines = nfrSource.split(/\r?\n/).filter(line => /^\|\s*NFR-[A-Z0-9-]+\s*\|/.test(line));
const nfrById = new Map();
for (const line of nfrLines) {
  const cells = line.split('|').slice(1, -1).map(cell => cell.trim());
  if (cells.length !== 4 || cells.some(cell => !cell)) fail('NFR catalogue row has missing target/evidence/owner fields');
  const [id, qualityAttribute, target, evidenceOwner] = cells;
  if (nfrById.has(id)) fail('NFR catalogue contains a duplicate ID: ' + id);
  const hasQuantifiedThreshold = /[0-9%≤≥]/.test(target);
  const hasTestableInvariant = /\b(?:zero|no|never|none|one|exactly|at least|at most|must|every|each|all|before|after|within|once|per|only|exclude|excludes|without|immutable|idempotent|reject|detect|prevent|preserve|reconcile|prove|verify|enforce|round-trip|round trip|disable|scope|fails|failure|cannot|required|operational)\b/i.test(target);
  if (!hasQuantifiedThreshold && !hasTestableInvariant) {
    fail(id + ' has no measurable threshold or explicitly testable invariant target');
  }
  const evidenceOwnerValidation = validateNfrEvidenceOwnerCell(evidenceOwner);
  if (!evidenceOwnerValidation.valid) {
    fail(id + ' lacks independently verifiable evidence and a valid WP owner: ' + evidenceOwnerValidation.errors.join('; '));
  }
  nfrById.set(id, {
    qualityAttribute,
    target,
    verificationEvidence: evidenceOwnerValidation.evidence,
    evidenceOwner: evidenceOwnerValidation.owner,
  });
}
if (nfrById.size !== 33) fail('expected 33 unique measurable WP-01 NFR targets; found ' + nfrById.size);

console.log('PASS WP-01 CAP-004 method trace register');
console.log('128/128 immutable R3 IDs, 21 copied source fields, WPs, bounded contexts and AT identifiers preserved.');
console.log('Trace depth: 55 identifier-level candidates; 68 domain-summary-only; 5 no-runtime-source findings (MNT-001–005).');
console.log('All GAR dispositions, rationales, follow-ups, reviewers and mapped task evidence match the source disposition file.');
console.log('Task mapping: 128/128 primary mappings; 110 primary tasks in the owning WP; 18 explicit cross-WP mappings; every support task ID and task title resolves in the 126-task plan.');
console.log('Source-to-runtime projection: 128/128 unique requirement rows; 18 columns isolate task ownership, implementation paths, verification evidence, and explicit runtime gaps.');
console.log('Requirement decomposition: 128/128 rows include accountable roles, preconditions, workflows, data, outputs, controls, downstream consumers and mapping rationale.');
console.log('Business scenario catalogue: 128/128 requirements define rejection, retry, cancellation, reversal, hold, rework, expiry, concurrency and recovery with justified N/A dispositions.');
console.log('NFR qualification: 33/33 unique targets include substantive verification evidence and separately validated WP ownership.');
console.log('Trace integrity: root-qualified, relative sibling, basename-only and punctuated paths resolve against the exact checkout; completion-prefix claims are rejected.');
console.log('Trace integrity: related foundations are distinguished from dedicated implementations; missing paths are explicit and no requirement is accepted by the trace.');
console.log('All 128 implementation states remain not_started and all 128 acceptance states remain NOT_VERIFIED.');
console.log('This validator checks trace-register integrity, not business acceptance or requirement completion.');

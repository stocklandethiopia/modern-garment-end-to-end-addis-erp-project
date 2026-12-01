const TRACE_PATH_ROOTS = ['backend', 'frontend', 'docs', 'scripts', '.github'];
const TRACE_SOURCE_FIELDS = [
  'backend_api_source_trace',
  'api_route_source_trace',
  'migration_schema_source_trace',
  'frontend_source_trace',
  'frontend_route_component_source_trace',
  'event_worker_integration_trace',
  'test_evidence_trace',
  'operator_runbook_trace',
];

function isExplicitMissingSourceDisposition(value) {
  const text = String(value ?? '').trim();
  if (!text) return true;

  return /^(?:NOT_FOUND|NO_RUNTIME_SOURCE_FOUND|NO_DEDICATED_RUNTIME_SOURCE|NO_SOURCE|NOT_IMPLEMENTED|NO_RUNBOOK)(?:\\s*[:—-]|\\b)/i.test(text)
    || /^No\\s+(?:dedicated|canonical|per-requirement|complete|specific)\\b.*\\b(?:found|exists|available|identified|implemented)\\b/i.test(text);
}

export function extractTraceSourcePaths(value) {
  const text = String(value ?? '');
  if (isExplicitMissingSourceDisposition(text)) return [];

  const paths = text.match(/(?:backend|frontend|docs|scripts|\\.github)\\/[A-Za-z0-9_./{}-]+\\.[A-Za-z0-9_-]+/g) ?? [];
  return [...new Set(paths.map((candidate) => candidate.replace(/[.,;:]+$/, '')))];
}

export function findMissingTraceSourcePaths(value, pathExists) {
  if (typeof pathExists !== 'function') throw new TypeError('pathExists must be a function');
  return extractTraceSourcePaths(value).filter((sourcePath) => !pathExists(sourcePath));
}

export function hasRequiredSupportingTasks(mappingScope, supportingTaskIds) {
  const supporting = Array.isArray(supportingTaskIds) ? supportingTaskIds.filter(Boolean) : [];
  if (mappingScope === 'CROSS_WP_PRIMARY_TASK_WITH_EXPLICIT_DEPENDENCIES') {
    return supporting.length > 0;
  }
  return mappingScope === 'PRIMARY_TASK_IN_OWNING_WP';
}

export const SOURCE_TO_RUNTIME_TRACE_FIELDS = TRACE_SOURCE_FIELDS;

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

const SOURCE_PATH_PATTERN = /(?:backend|frontend|docs|scripts|\\.github)\\/[A-Za-z0-9_./{}-]+\\.[A-Za-z0-9_-]+/g;
const SOURCE_BASENAME_PATTERN = /^([A-Za-z0-9_.-]+\\.[A-Za-z0-9_-]+)$/;

function isExplicitMissingSourceDisposition(value) {
  const text = String(value ?? '').trim();
  if (!text) return true;

  return /^(?:NOT_FOUND|NO_RUNTIME_SOURCE_FOUND|NO_DEDICATED_RUNTIME_SOURCE|NO_SOURCE|NOT_IMPLEMENTED|NO_RUNBOOK)(?:\\s*[:—-]|\\b)/i.test(text)
    || /^No\\s+(?:dedicated|canonical|per-requirement|complete|specific)\\b.*\\b(?:found|exists|available|identified|implemented)\\b/i.test(text);
}

/**
 * Extract explicit repository paths and resolve a following basename-only
 * entry against the directory of the preceding explicit path. This supports
 * concise trace entries such as:
 *   backend/tests/Feature/FirstTest.php; SecondTest.php
 *
 * A basename with no preceding directory is retained as a missing path by
 * findMissingTraceSourcePaths; it is never silently accepted.
 */
export function extractTraceSourcePaths(value) {
  const text = String(value ?? '');
  if (isExplicitMissingSourceDisposition(text)) return [];

  const paths = [];
  let previousDirectory = null;

  for (const segment of text.split(/[;,]/)) {
    const explicitPaths = segment.match(SOURCE_PATH_PATTERN) ?? [];
    if (explicitPaths.length > 0) {
      for (const candidate of explicitPaths) {
        const sourcePath = candidate.replace(/[.,;:]+$/, '');
        paths.push(sourcePath);
        const separator = sourcePath.lastIndexOf('/');
        previousDirectory = separator > 0 ? sourcePath.slice(0, separator) : null;
      }

      // A segment may contain prose plus a basename following its last
      // explicit path. Resolve only a token that is unambiguously a filename.
      const lastPath = explicitPaths[explicitPaths.length - 1];
      const tail = segment.slice(segment.lastIndexOf(lastPath) + lastPath.length).trim();
      const tailBasename = tail.match(SOURCE_BASENAME_PATTERN);
      if (tailBasename && previousDirectory) {
        paths.push(`${previousDirectory}/${tailBasename[1]}`);
      }
      continue;
    }

    const basename = segment.trim().replace(/^['"`]|['"`]$/g, '').match(SOURCE_BASENAME_PATTERN);
    if (basename) {
      paths.push(previousDirectory
        ? `${previousDirectory}/${basename[1]}`
        : basename[1]);
    }
  }

  return [...new Set(paths)];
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

/**
 * Runtime trace values are status-prefixed free text. Reject a completion
 * token even when followed by a colon/dash and an explanatory sentence.
 * More specific non-completion values such as IMPLEMENTED_CANDIDATE and
 * PARTIAL_FOUND_NOT_ACCEPTED remain valid trace dispositions.
 */
export function isCompletionRuntimeDisposition(value) {
  return /^(?:ACCEPTED|COMPLETE(?:D)?|IMPLEMENTED|PRODUCTION(?:[\\s_-]+)READY)(?=$|[\\s:—–-])/i
    .test(String(value ?? '').trim());
}

export const SOURCE_TO_RUNTIME_TRACE_FIELDS = TRACE_SOURCE_FIELDS;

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

const SOURCE_PATH_PATTERN = /(?:backend|frontend|docs|scripts|\.github)\/[A-Za-z0-9_./{}-]+\.[A-Za-z0-9_-]+/g;
const SOURCE_BASENAME_PATTERN = /^([A-Za-z0-9_.-]+\.[A-Za-z0-9_-]+)$/;

function isExplicitMissingSourceDisposition(value) {
  const text = String(value ?? '').trim();
  if (!text) return true;

  return /^(?:NOT_FOUND|NO_RUNTIME_SOURCE_FOUND|NO_DEDICATED_RUNTIME_SOURCE|NO_SOURCE|NOT_IMPLEMENTED|NO_RUNBOOK)(?:\s*[:—-]|\b)/i.test(text)
    || /^No\s+(?:dedicated|canonical|per-requirement|complete|specific)\b.*\b(?:found|exists|available|identified|implemented)\b/i.test(text);
}

/**
 * Extract repository paths from semicolon/comma-separated trace prose.
 *
 * Root-qualified paths reset the path context. A sibling directory entry
 * (for example "Enterprise/TenantController.php") resolves against the
 * parent of the preceding root-qualified path directory, while a basename
 * (for example "TenantInvitationController.php") resolves against the most
 * recently resolved directory. This handles compact same-domain source
 * lists without silently dropping secondary files.
 */
export function extractTraceSourcePaths(value) {
  const text = String(value ?? '');
  if (isExplicitMissingSourceDisposition(text)) return [];

  const paths = [];
  let currentDirectory = null;
  let siblingBaseDirectory = null;

  for (const segment of text.split(/[;,]/)) {
    const explicitPaths = segment.match(SOURCE_PATH_PATTERN) ?? [];
    if (explicitPaths.length > 0) {
      for (const candidate of explicitPaths) {
        const sourcePath = candidate.replace(/[.,;:]+$/, '');
        paths.push(sourcePath);
        const separator = sourcePath.lastIndexOf('/');
        currentDirectory = separator > 0 ? sourcePath.slice(0, separator) : null;
        const parentSeparator = currentDirectory?.lastIndexOf('/') ?? -1;
        siblingBaseDirectory = parentSeparator > 0
          ? currentDirectory.slice(0, parentSeparator)
          : null;
      }
      continue;
    }

    const token = segment.trim().replace(/^['"`]|['"`]$/g, '').replace(/[.,:]+$/, '');
    if (!token) continue;

    // A root-qualified path must never be re-rooted beneath a prior sibling directory.
    if (/^(?:backend|frontend|docs|scripts|\.github)\//.test(token)) {
      paths.push(token);
      const separator = token.lastIndexOf('/');
      currentDirectory = separator > 0 ? token.slice(0, separator) : null;
      const parentSeparator = currentDirectory?.lastIndexOf('/') ?? -1;
      siblingBaseDirectory = parentSeparator > 0
        ? currentDirectory.slice(0, parentSeparator)
        : null;
      continue;
    }

    if (/^(?:[A-Za-z0-9_.-]+\/)+[A-Za-z0-9_.-]+\.[A-Za-z0-9_-]+$/.test(token)) {
      const sourcePath = siblingBaseDirectory
        ? `${siblingBaseDirectory}/${token}`
        : token;
      paths.push(sourcePath);
      const separator = sourcePath.lastIndexOf('/');
      currentDirectory = separator > 0 ? sourcePath.slice(0, separator) : null;
      continue;
    }

    const trailingBasename = token.match(/([A-Za-z0-9_.-]+\\.[A-Za-z0-9_-]+)$/)?.[1];
    if (trailingBasename) {
      paths.push(currentDirectory ? `${currentDirectory}/${trailingBasename}` : trailingBasename);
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
  return /^(?:ACCEPTED|COMPLETE(?:D)?|IMPLEMENTED|PRODUCTION(?:[\s_\-\u2010-\u2015\u2212\uFE58\uFE63\uFF0D]+)READY)(?=$|[\s:\u2010-\u2015\u2212\uFE58\uFE63\uFF0D-])/i
    .test(String(value ?? '').trim());
}

export const SOURCE_TO_RUNTIME_TRACE_FIELDS = TRACE_SOURCE_FIELDS;

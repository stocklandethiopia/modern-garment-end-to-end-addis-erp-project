import path from 'node:path';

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

export const TRACE_SOURCE_ROOTS = ['backend', 'frontend', 'docs', 'scripts', '.github'];
const SOURCE_ROOTS = TRACE_SOURCE_ROOTS;
const FILE_TOKEN_PATTERN = /(?:\.{1,2}\/)?(?:[A-Za-z0-9_.-]+\/)*[A-Za-z0-9_.-]+\.(?:php|ts|tsx|js|jsx|mjs|cjs|html|css|scss|json|csv|md|yaml|yml|xml|sh|py|txt|sql|lock|toml|ini|conf|example)\b/gi;

function isExplicitMissingSourceDisposition(value) {
  const text = String(value ?? '').trim();
  if (!text) return true;

  return /^(?:NOT_FOUND|NO_RUNTIME_SOURCE_FOUND|NO_DEDICATED_RUNTIME_SOURCE|NO_SOURCE|NOT_IMPLEMENTED|NO_RUNBOOK)(?:\s*[:—-]|\b)/i.test(text)
    || /^No\s+(?:dedicated|canonical|per-requirement|complete|specific)\b.*\b(?:found|exists|available|identified|implemented)\b/i.test(text);
}

function trimPathToken(value) {
  return String(value ?? '')
    .trim()
    .replace(/^[("'\x60[{]+/, '')
    .replace(/[.,;:!?)}\]]+$/, '');
}

function isRepositoryRootedPath(value) {
  return SOURCE_ROOTS.some(root => value === root || value.startsWith(root + '/'));
}

function safeNormalizeRepositoryPath(value) {
  const normalized = path.posix.normalize(value);
  if (normalized === '.' || normalized === '..' || normalized.startsWith('../') || path.posix.isAbsolute(normalized)) {
    return null;
  }
  if (!isRepositoryRootedPath(normalized)) return null;
  return normalized;
}

function ancestorDirectories(directory) {
  const result = [];
  let current = directory;

  while (current && current !== '.') {
    result.push(current);
    const parent = path.posix.dirname(current);
    if (parent === current) break;
    current = parent;
  }
  result.push('.');
  return result;
}

function resolveRelativeTracePath(candidate, contextDirectory, pathExists) {
  if (!contextDirectory) return null;

  const directories = ancestorDirectories(contextDirectory);
  const candidates = [...new Set(directories
    .map(directory => safeNormalizeRepositoryPath(path.posix.join(directory, candidate)))
    .filter(Boolean))];

  if (candidates.length === 0) return null;
  if (typeof pathExists === 'function') {
    const existing = candidates.find(sourcePath => pathExists(sourcePath));
    if (existing) return existing;

    // Source maps sometimes continue a list with a bare filename even when
    // the next item moves into another domain folder. Resolve that filename
    // only when the exact repository tree contains one unambiguous match.
    if (typeof pathExists.resolveBasename === 'function') {
      const basenameMatches = pathExists.resolveBasename(path.posix.basename(candidate));
      if (Array.isArray(basenameMatches) && basenameMatches.length === 1) {
        return basenameMatches[0];
      }
    }
  }

  // Preserve an unresolved candidate so findMissingTraceSourcePaths fails
  // closed instead of silently dropping an unresolvable source reference.
  return candidates[0];
}

export function extractTraceSourcePaths(value, pathExists = null) {
  const text = String(value ?? '');
  if (isExplicitMissingSourceDisposition(text)) return [];

  const paths = [];
  let contextDirectory = null;

  for (const match of text.matchAll(FILE_TOKEN_PATTERN)) {
    const candidate = trimPathToken(match[0]);
    if (!candidate) continue;

    let resolved = null;
    if (isRepositoryRootedPath(candidate)) {
      resolved = safeNormalizeRepositoryPath(candidate);
    } else if (contextDirectory) {
      // Relative directory paths and basename-only siblings inherit the nearest
      // preceding source directory. Existing-file lookup walks parent folders
      // so "Enterprise/Foo.php" can resolve beside a preceding Auth/Foo.php.
      resolved = resolveRelativeTracePath(candidate, contextDirectory, pathExists);
    }

    if (!resolved && typeof pathExists === 'function' && !candidate.includes('/')) {
      // A basename without directory context is valid only when the exact
      // checkout contains one matching file. Preserve unresolved/ambiguous
      // tokens so the verifier reports the gap instead of silently dropping it.
      const basenameMatches = typeof pathExists.resolveBasename === 'function'
        ? pathExists.resolveBasename(candidate)
        : [];
      resolved = Array.isArray(basenameMatches) && basenameMatches.length === 1
        ? basenameMatches[0]
        : candidate;
    }

    if (!resolved) continue;
    if (!paths.includes(resolved)) paths.push(resolved);
    contextDirectory = path.posix.dirname(resolved);
  }

  return paths;
}

export function findMissingTraceSourcePaths(value, pathExists) {
  if (typeof pathExists !== 'function') throw new TypeError('pathExists must be a function');

  return extractTraceSourcePaths(value, pathExists)
    .filter(sourcePath => !pathExists(sourcePath));
}

export function isCompletionRuntimeDisposition(value) {
  const normalized = String(value ?? '')
    .normalize('NFKC')
    .trim()
    .replace(/[\u2010-\u2015\u2212]/g, '-')
    .replace(/\s+/g, ' ')
    .toUpperCase();

  return /^(?:(?:ACCEPTED|COMPLETE|COMPLETED|IMPLEMENTED)(?:$|[\s:—-])|(?:PRODUCTION(?:_READY|\s*-\s*READY|\s+READY)|RELEASE(?:_QUALIFIED|\s*-\s*QUALIFIED|\s+QUALIFIED))(?:$|\s*[:—-]))/.test(normalized);
}

export function hasRequiredSupportingTasks(mappingScope, supportingTaskIds) {
  const supporting = Array.isArray(supportingTaskIds) ? supportingTaskIds.filter(Boolean) : [];
  if (mappingScope === 'CROSS_WP_PRIMARY_TASK_WITH_EXPLICIT_DEPENDENCIES') {
    return supporting.length > 0;
  }
  return mappingScope === 'PRIMARY_TASK_IN_OWNING_WP';
}

export const SOURCE_TO_RUNTIME_TRACE_FIELDS = TRACE_SOURCE_FIELDS;

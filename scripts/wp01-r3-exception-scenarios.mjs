export const REQUIRED_EXCEPTION_SCENARIO_CATEGORIES = Object.freeze([
  'Rejection', 'Retry', 'Cancellation', 'Reversal', 'Hold', 'Rework', 'Expiry', 'Concurrency', 'Recovery',
]);
const CATEGORY_SET = new Set(REQUIRED_EXCEPTION_SCENARIO_CATEGORIES);

export function validateRequirementExceptionScenarios(value, requirementId) {
  const errors = [];
  const entries = String(value ?? '').split(/\s+\|\|\s+/).map(part => part.trim()).filter(Boolean);
  const parsed = new Map();
  for (const entry of entries) {
    const match = entry.match(/^([A-Za-z]+)\[(APPLICABLE|NOT_APPLICABLE)\]:\s*(.+)$/s);
    if (!match) {
      errors.push('scenario entry must use Category[APPLICABLE|NOT_APPLICABLE]: description');
      continue;
    }
    const [, category, status, description] = match;
    if (!CATEGORY_SET.has(category)) {
      errors.push('unsupported scenario category: ' + category);
      continue;
    }
    if (parsed.has(category)) {
      errors.push('duplicate scenario category: ' + category);
      continue;
    }
    const body = description.trim();
    if (body.length < 90) errors.push(category + ' scenario is too short to define a testable path');
    if (!body.includes(requirementId)) errors.push(category + ' scenario is not tied to requirement ' + requirementId);
    if (status === 'NOT_APPLICABLE'
        && !/not applicable to this requirement because .{30,}/i.test(body)) {
      errors.push(category + ' NOT_APPLICABLE disposition requires a domain-specific reason');
    }
    if (status === 'APPLICABLE'
        && !/(assert|verify|enforce|block|hold|cancel|withdraw|close|create|preserve|replay|race|revoke|correct|amend|revise|test|apply|inspect|supersede|reject|inject|prevent|expire|use|route|record|link|retain|retrain|repeat|produce|submit|transfer|move|reconcile|update|release|prove|reverse|invoke|compensat|rerun|supersede|restore|execute|check|withhold|test|map|validate|confirm|review|recover)/i.test(body)) {
      errors.push(category + ' APPLICABLE disposition lacks an observable verification action');
    }
    parsed.set(category, { status, body });
  }
  for (const category of REQUIRED_EXCEPTION_SCENARIO_CATEGORIES) {
    if (!parsed.has(category)) errors.push('missing scenario category: ' + category);
  }
  for (const category of parsed.keys()) {
    if (!CATEGORY_SET.has(category)) errors.push('unexpected scenario category: ' + category);
  }
  return { valid: errors.length === 0, errors, scenarios: parsed };
}

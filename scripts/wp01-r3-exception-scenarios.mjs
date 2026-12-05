export const REQUIRED_EXCEPTION_SCENARIO_CATEGORIES = Object.freeze([
  'Rejection', 'Retry', 'Cancellation', 'Reversal', 'Hold', 'Rework', 'Expiry', 'Concurrency', 'Recovery',
]);
const CATEGORY_SET = new Set(REQUIRED_EXCEPTION_SCENARIO_CATEGORIES);
const CRM_EXCEPTION_RULES = Object.freeze({
  'CRM-001': {
    Cancellation: /party|partyrole|relationship|account|buyer|supplier/i,
    Hold: /party|partyrole|identity|due diligence|relationship/i,
    Rework: /party|partyrole|account|buyer|supplier|contact/i,
  },
  'CRM-002': {
    Cancellation: /party|hierarchy|legal identity|tin|licen[cs]e|bill-to|ship-to/i,
    Hold: /party|account|legal name|tin|licen[cs]e|bill-to|ship-to/i,
    Rework: /party|hierarchy|legal name|tin|licen[cs]e|bill-to|ship-to/i,
  },
  'CRM-003': {
    Cancellation: /supplier|qualification|purchase order|payable/i,
    Hold: /supplier|due diligence|sanction|conflict|qualification|certification/i,
    Rework: /supplier|due diligence|beneficial ownership|qualification|certification/i,
  },
  'CRM-004': {
    Cancellation: /buyer|rfq|quotation|sample request|correspondence/i,
    Hold: /buyer|rfq|quotation|sample request|technical specification/i,
    Rework: /buyer|rfq|quotation|sample request|claim|correspondence/i,
  },
  'CRM-005': {
    Cancellation: /party role|contract|bank detail|compliance document/i,
    Hold: /party|contract|bank.detail|compliance.document|maker.checker/i,
    Rework: /party role|contract|bank account|compliance.document|reviewer/i,
  },
});
const CRM_MISCLASSIFIED_DOMAIN = /\b(?:initiative|opportunity|range|assortment|promotion|forecast|OTB)\b/i;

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
  const crmRules = CRM_EXCEPTION_RULES[requirementId];
  if (crmRules) {
    for (const [category, requiredTerms] of Object.entries(crmRules)) {
      const scenario = parsed.get(category);
      if (!scenario) continue;
      if (scenario.status !== 'APPLICABLE') {
        errors.push(requirementId + ' ' + category + ' must be an applicable party/account lifecycle scenario');
      }
      if (CRM_MISCLASSIFIED_DOMAIN.test(scenario.body)) {
        errors.push(requirementId + ' ' + category + ' contains an unrelated merchandising lifecycle scenario');
      }
      if (!requiredTerms.test(scenario.body)) {
        errors.push(requirementId + ' ' + category + ' is not specific to its party/account/supplier/buyer requirement');
      }
    }
  }
  for (const category of REQUIRED_EXCEPTION_SCENARIO_CATEGORIES) {
    if (!parsed.has(category)) errors.push('missing scenario category: ' + category);
  }
  for (const category of parsed.keys()) {
    if (!CATEGORY_SET.has(category)) errors.push('unexpected scenario category: ' + category);
  }
  return { valid: errors.length === 0, errors, scenarios: parsed };
}

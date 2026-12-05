const MAX_WORK_PACKAGE = 16;
const OWNER_TOKEN = /WP-(\d{2})(?:\s*[–—-]\s*WP-(\d{2}))?/gi;
const EVIDENCE_PATTERN = /\b(?:test|tests|report|trace|artifact|catalogue|catalog|result|output|metrics|rehearsal|checklist|check|verification|drill|profile|measurement|evidence|reconciliation|schema|dashboard|probe|suite|scan|inspection|audit|log|contract|journey|review|run|curve|plan|design|restore|assertion|percentile|query|document|index|grant|policy|workload|diff|validation|classification|round-trip|round trip|alert|redaction|monitoring|failure|response|retry|latency|recovery|benchmark|statement|proof)\b/i;
const PLACEHOLDER_EVIDENCE_PATTERN = /\b(?:no|none|not|tbd|todo|pending|unknown|unavailable)\s+(?:verified\s+)?(?:verification\s+)?(?:evidence|test|tests|report|artifact|result|measurement|check|run|owner)\b|\b(?:to be defined|to be supplied|not yet (?:defined|available|provided|run|executed)|pending verification|not run|not executed|placeholder)\b/i;

function validateWorkPackageOwner(owner) {
  const source = String(owner ?? '').trim();
  if (/^all WPs$/i.test(source)) {
    return { valid: true, packages: Array.from({ length: MAX_WORK_PACKAGE + 1 }, (_, i) => i), errors: [] };
  }
  const matches = [...source.matchAll(OWNER_TOKEN)];
  const residue = source.replace(OWNER_TOKEN, '').replace(/[\s,/]+/g, '');
  const errors = [];
  const packages = new Set();

  if (matches.length === 0 || residue !== '') {
    errors.push('owner must use explicit WP-00 through WP-16 identifiers, lists, or ascending ranges');
  }

  for (const match of matches) {
    const first = Number(match[1]);
    const last = match[2] === undefined ? first : Number(match[2]);
    if (first > MAX_WORK_PACKAGE || last > MAX_WORK_PACKAGE) {
      errors.push('owner references a work package outside the approved WP-00 through WP-16 set');
      continue;
    }
    if (last < first) {
      errors.push('work-package owner ranges must be ascending');
      continue;
    }
    for (let value = first; value <= last; value += 1) {
      if (packages.has(value)) {
        errors.push('owner repeats a work package or overlapping range');
        break;
      }
      packages.add(value);
    }
  }

  return { valid: errors.length === 0, packages: [...packages].sort((a, b) => a - b), errors };
}

export function validateNfrEvidenceOwnerCell(value) {
  const source = String(value ?? '').trim();
  const separator = source.lastIndexOf(';');
  if (separator <= 0) {
    return { valid: false, evidence: '', owner: '', errors: ['evidence and owner must be separated by a semicolon'] };
  }

  const evidence = source.slice(0, separator).trim();
  const owner = source.slice(separator + 1).trim();
  const errors = [];
  const ownerValidation = validateWorkPackageOwner(owner);

  if (evidence.length < 20 || !EVIDENCE_PATTERN.test(evidence)) {
    errors.push('verification evidence is missing or not a substantive test/report/artifact description');
  }
  if (PLACEHOLDER_EVIDENCE_PATTERN.test(evidence)) {
    errors.push('placeholder or explicitly unavailable verification evidence is not acceptable');
  }
  if (!ownerValidation.valid) errors.push(...ownerValidation.errors);

  return {
    valid: errors.length === 0,
    evidence,
    owner,
    packages: ownerValidation.packages,
    errors,
  };
}

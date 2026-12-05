const OWNER_PATTERN = /^(?:all WPs|WP-\d{2}(?:(?:\s*[,/]\s*WP-\d{2})|(?:\s*[–—-]\s*WP-\d{2}))*)$/i;
const EVIDENCE_PATTERN = /\b(?:test|tests|report|trace|artifact|catalogue|catalog|result|output|metrics|rehearsal|checklist|check|verification|drill|profile|measurement|evidence|reconciliation|schema|dashboard|probe|suite|scan|inspection|audit|log|contract|journey|review|run|curve|plan|design|restore|assertion|percentile|query|document|index|grant|policy|workload|diff|validation|classification|round-trip|round trip|alert|redaction|monitoring|failure|response|retry|latency|recovery|benchmark|statement|proof)\b/i;

export function validateNfrEvidenceOwnerCell(value) {
  const source = String(value ?? '').trim();
  const separator = source.lastIndexOf(';');
  if (separator <= 0) {
    return { valid: false, evidence: '', owner: '', errors: ['evidence and owner must be separated by a semicolon'] };
  }
  const evidence = source.slice(0, separator).trim();
  const owner = source.slice(separator + 1).trim();
  const errors = [];
  if (evidence.length < 20 || !EVIDENCE_PATTERN.test(evidence)) {
    errors.push('verification evidence is missing or not a substantive test/report/artifact description');
  }
  if (!OWNER_PATTERN.test(owner)) {
    errors.push('evidence owner must be one or more explicit WP-## identifiers or all WPs');
  }
  return { valid: errors.length === 0, evidence, owner, errors };
}

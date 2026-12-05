#!/usr/bin/env node
import { createHash } from 'node:crypto';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname ?? new URL('.', import.meta.url).pathname, '..');
const cataloguePath = resolve(root, 'backend/resources/regulatory/ethiopia-authority-catalogue.v1.json');

function fail(message) {
  console.error(`Ethiopia authority catalogue verification failed: ${message}`);
  process.exitCode = 1;
}

function gitBlobSha1(bytes) {
  const header = Buffer.from(`blob ${bytes.length}\0`, 'utf8');
  return createHash('sha1').update(Buffer.concat([header, bytes])).digest('hex');
}

try {
  const raw = await readFile(cataloguePath);
  const catalogue = JSON.parse(raw.toString('utf8'));

  if (catalogue.schema_version !== '1.0.0'
    || catalogue.catalogue_id !== 'ET-AUTHORITY-DISCOVERY'
    || catalogue.catalogue_version !== '1.0.0'
    || catalogue.country_code !== 'ET'
    || catalogue.status !== 'DISCOVERY_ONLY') {
    fail('catalogue identity, schema, country or discovery-only status changed unexpectedly.');
  }

  if (!Array.isArray(catalogue.authorities) || catalogue.authorities.length !== 11) {
    fail('the source-derived directory must contain exactly 11 named unique authorities.');
  }
  if (!Array.isArray(catalogue.sectors) || catalogue.sectors.length !== 14) {
    fail('the source directory must retain all 14 sector mappings.');
  }

  const authorityCodes = new Set((catalogue.authorities ?? []).map((entry) => entry.authority_code));
  if (authorityCodes.size !== catalogue.authorities.length) {
    fail('authority codes must be unique within the versioned catalogue.');
  }

  for (const entry of catalogue.authorities ?? []) {
    if (entry.authority_level !== 'OTHER'
      || entry.jurisdiction_code !== 'ET'
      || !Array.isArray(entry.official_domains)
      || entry.official_domains.length === 0
      || !Array.isArray(entry.official_starting_points)
      || entry.official_starting_points.length === 0) {
      fail(`authority entry ${entry.authority_code ?? '(unknown)'} is missing its conservative runtime mapping or official source fields.`);
    }
  }

  for (const sector of catalogue.sectors ?? []) {
    for (const code of sector.authority_codes ?? []) {
      if (!authorityCodes.has(code)) {
        fail(`sector ${sector.sector_code} refers to unknown authority code ${code}.`);
      }
    }
  }

  if (catalogue.import_policy?.explicit_selection_required !== true
    || catalogue.import_policy?.auto_seed !== false
    || catalogue.import_policy?.legal_instruments_created !== false
    || catalogue.import_policy?.statutory_rules_created !== false
    || catalogue.import_policy?.statutory_activation !== false
    || catalogue.import_policy?.source_verification !== false) {
    fail('the import policy must require explicit selection and prohibit automatic legal/rule activation.');
  }

  for (const unresolved of catalogue.unresolved_scope ?? []) {
    if (unresolved.importable !== false) {
      fail(`unresolved scope ${unresolved.scope_code} must remain non-importable.`);
    }
  }

  if (!Array.isArray(catalogue.source_files) || catalogue.source_files.length !== 2) {
    fail('exactly the two approved Ethiopia source files must pin the authority directory.');
  } else {
    for (const source of catalogue.source_files) {
      const filePath = resolve(root, source.path);
      const bytes = await readFile(filePath);
      const actual = gitBlobSha1(bytes);
      if (actual !== source.git_blob_sha1) {
        fail(`source pin mismatch for ${source.path}: expected ${source.git_blob_sha1}, observed ${actual}.`);
      }
    }
  }

  if (process.exitCode === 1) {
    process.exit(1);
  }

  console.log(`Ethiopia authority catalogue ${catalogue.catalogue_version}: ${catalogue.authorities.length} authorities, ${catalogue.sectors.length} sectors; both source Git blob pins verified; discovery-only/no-activation policy intact.`);
} catch (error) {
  console.error(error instanceof Error ? error.stack : String(error));
  process.exit(1);
}

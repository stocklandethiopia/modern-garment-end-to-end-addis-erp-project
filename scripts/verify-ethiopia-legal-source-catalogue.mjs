#!/usr/bin/env node
import { createHash } from 'node:crypto';
import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname ?? new URL('.', import.meta.url).pathname, '..');
const cataloguePath = resolve(root, 'backend/resources/regulatory/ethiopia-legal-source-catalogue.v1.json');
const registerPath = resolve(root, 'docs/localization/ethiopia-legal-regulatory-register.md');
const expectedEntries = 34;
const allowedDirectoryCodes = new Set([
  'ET-MOR', 'ET-MOJ-LAWS', 'ET-NBE', 'ET-POESSA', 'ET-AABE', 'ET-MOTRI',
]);

function gitBlobSha1(bytes) {
  return createHash('sha1').update(Buffer.concat([
    Buffer.from('blob '+bytes.length+'\0', 'utf8'),
    bytes,
  ])).digest('hex');
}

function fail(message) {
  console.error('Ethiopia legal-source catalogue verification failed: '+message);
  process.exitCode = 1;
}

try {
  const [raw, registerBytes] = await Promise.all([
    readFile(cataloguePath),
    readFile(registerPath),
  ]);
  const catalogue = JSON.parse(raw.toString('utf8'));
  const registerText = registerBytes.toString('utf8');
  const actualRegisterSha1 = gitBlobSha1(registerBytes);

  if (catalogue.catalogue_id !== 'ET-LEGAL-SOURCE-DISCOVERY'
    || catalogue.catalogue_version !== '1.1.0'
    || catalogue.catalogue_status !== 'DISCOVERY_ONLY'
    || catalogue.country_code !== 'ETH'
    || catalogue.source_register_path !== 'docs/localization/ethiopia-legal-regulatory-register.md') {
    fail('catalogue identity, country, version or discovery-only status changed unexpectedly.');
  }

  if (catalogue.source_register_git_blob_sha1 !== actualRegisterSha1) {
    fail('accepted Ethiopia legal register Git blob pin does not match the checked-out bytes.');
  }

  if (!Array.isArray(catalogue.sources)
    || catalogue.sources.length !== expectedEntries
    || catalogue.entry_count !== expectedEntries) {
    fail('legal-source discovery catalogue must contain exactly '+expectedEntries+' versioned entries.');
  }

  const sourceCodes = new Set();
  for (const entry of catalogue.sources ?? []) {
    if (typeof entry.source_code !== 'string' || entry.source_code.trim() === '' || sourceCodes.has(entry.source_code)) {
      fail('legal-source source_code values must be unique and non-empty.');
      continue;
    }
    sourceCodes.add(entry.source_code);

    let parsedUrl;
    try {
      parsedUrl = new URL(entry.source_url);
    } catch {
      fail('source '+entry.source_code+' has an invalid source URL.');
      continue;
    }

    if (parsedUrl.protocol !== 'https:' || parsedUrl.hostname.toLowerCase() !== String(entry.source_host).toLowerCase()
      || !registerText.includes(entry.source_url)) {
      fail('source '+entry.source_code+' URL/host must be HTTPS and occur verbatim in the accepted source register.');
    }

    if (entry.source_host_directory_authority_code !== null
      && !allowedDirectoryCodes.has(entry.source_host_directory_authority_code)) {
      fail('source '+entry.source_code+' has an unknown host-directory hint code.');
    }

    if (!['OFFICIAL_SOURCE_FILE_LINK', 'OFFICIAL_SOURCE_INDEX', 'OFFICIAL_CATALOGUE_RECORD'].includes(entry.source_kind)
      || !['PROCLAMATION', 'REGULATION', 'DIRECTIVE', 'STANDARD', 'OTHER_OR_INDEX'].includes(entry.instrument_type)) {
      fail('source '+entry.source_code+' has an invalid discovery classification.');
    }

    if (!Array.isArray(entry.aliases) || !Array.isArray(entry.related_identifiers)
      || !Array.isArray(entry.source_register_sections) || entry.source_register_sections.length === 0
      || !Array.isArray(entry.sector_codes) || entry.sector_codes.length === 0) {
      fail('source '+entry.source_code+' is missing source-register mapping metadata.');
    }

    if (entry.source_published_on !== null
      && !/^\\d{4}-\\d{2}-\\d{2}$/.test(entry.source_published_on)) {
      fail('source '+entry.source_code+' has an invalid underlying publication date.');
    }
    if (entry.source_listed_on !== null
      && !/^\\d{4}-\\d{2}-\\d{2}$/.test(entry.source_listed_on)) {
      fail('source '+entry.source_code+' has an invalid authority listing date.');
    }
    if ((entry.source_published_on === null) !== (entry.source_publication_reference === null)
      || (entry.source_listed_on === null) !== (entry.source_listing_url === null)) {
      fail('source '+entry.source_code+' has incomplete publication/listing provenance pairs.');
    }
    if (entry.source_listing_url !== null) {
      let listing;
      try {
        listing = new URL(entry.source_listing_url);
      } catch {
        fail('source '+entry.source_code+' has an invalid authority listing URL.');
      }
      if (!listing || listing.protocol !== 'https:' || listing.hostname.toLowerCase() !== String(entry.source_host).toLowerCase()
        || !registerText.includes(entry.source_listing_url)) {
        fail('source '+entry.source_code+' listing URL/host must be HTTPS and occur verbatim in the accepted source register.');
      }
    }

    if (entry.discovery_status !== 'DISCOVERED'
      || entry.source_capture_status !== 'NOT_CAPTURED'
      || entry.source_integrity_status !== 'NOT_VERIFIED'
      || entry.official_source_verification_status !== 'NOT_VERIFIED'
      || entry.legal_applicability_status !== 'NOT_DETERMINED'
      || entry.statutory_activation_status !== 'NOT_ACTIVE'
      || entry.rate_parameters !== null
      || entry.rule_payload !== null
      || entry.requires_private_source_capture !== true
      || entry.requires_independent_source_verification !== true) {
      fail('source '+entry.source_code+' must remain discovery-only, unverified, non-applicable and non-active without rule values.');
    }
  }

  const vatAmendment = (catalogue.sources ?? []).find((entry) => entry.source_code === 'ET-LEGAL-034');
  if (!vatAmendment
    || vatAmendment.related_identifiers?.includes('596/2026') !== true
    || vatAmendment.source_published_on !== '2026-10-27'
    || vatAmendment.source_listed_on !== '2026-12-03'
    || vatAmendment.source_listing_url !== 'https://justice.gov.et/en/sector/finance-tax/'
    || vatAmendment.source_publication_reference !== 'Federal Negarit Gazette, 33rd Year No. 2, Addis Ababa, 27 October 2026, pages 20308–20312') {
    fail('ET-LEGAL-034 must preserve the Gazette publication date separately from the Ministry of Justice listing date.');
  }

  if (catalogue.policy?.source_register_is_research_input !== true
    || catalogue.policy?.catalogue_entries_are_legal_instruments !== false
    || catalogue.policy?.import_creates_statutory_rules !== false
    || catalogue.policy?.import_performs_legal_applicability !== false
    || catalogue.policy?.automatic_statutory_activation !== false
    || catalogue.policy?.rates_thresholds_and_calculation_payloads_are_never_seeded !== true) {
    fail('catalogue legal-source/no-rule/no-activation policy was changed.');
  }

  if (process.exitCode === 1) process.exit(1);
  console.log('Ethiopia legal-source catalogue '+catalogue.catalogue_version+': '+catalogue.sources.length
    +' discovery entries; source-register blob pin '+actualRegisterSha1+' verified; no legal rule values or automatic activation.');
} catch (error) {
  console.error(error instanceof Error ? error.stack : String(error));
  process.exit(1);
}

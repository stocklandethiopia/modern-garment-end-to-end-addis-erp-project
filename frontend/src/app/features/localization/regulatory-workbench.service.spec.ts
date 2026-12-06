import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting, HttpTestingController } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';

import { RegulatoryWorkbenchService } from './regulatory-workbench.service';

describe('RegulatoryWorkbenchService', () => {
  let service: RegulatoryWorkbenchService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    service = TestBed.inject(RegulatoryWorkbenchService);
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  it('uploads statutory source bytes as multipart data and receives the server-generated UUID and SHA-256', () => {
    const file = new File(['official source bytes'], 'gazette.pdf', { type: 'application/pdf' });
    service.uploadStatutorySource(file).subscribe((response) => {
      expect(response.data.id).toBe('document-1');
      expect(response.data.sha256).toBe('a'.repeat(64));
    });

    const upload = http.expectOne('/api/v1/regulatory/source-documents/upload');
    expect(upload.request.method).toBe('POST');
    expect(upload.request.body).toBeInstanceOf(FormData);
    const uploadedFile = (upload.request.body as FormData).get('file');
    expect(uploadedFile).toBeInstanceOf(File);
    expect(uploadedFile).toMatchObject({ name: file.name, type: file.type, size: file.size });
    expect(upload.request.headers.has('Content-Type')).toBe(false);
    upload.flush({ data: {
      id: 'document-1',
      document_code: 'ET-STAT-SOURCE-1',
      original_filename: 'gazette.pdf',
      media_type: 'application/pdf',
      byte_size: file.size,
      sha256: 'a'.repeat(64),
      classification_status: 'PENDING',
      access_classification: 'RESTRICTED',
      uploaded_at: '2026-12-02T00:00:00Z',
    } });
  });

  it('reads the source-pinned Ethiopia catalogue and submits only selected tenant import entries', () => {
    service.listAuthorityCatalogue().subscribe((response) => {
      expect(response.data.catalogue_id).toBe('ET-AUTHORITY-DISCOVERY');
      expect(response.data.catalogue_version).toBe('1.0.0');
      expect(response.data.authorities).toHaveLength(1);
    });
    const catalogue = http.expectOne('/api/v1/regulatory/authority-catalogue');
    expect(catalogue.request.method).toBe('GET');
    catalogue.flush({ data: {
      catalogue_id: 'ET-AUTHORITY-DISCOVERY',
      catalogue_version: '1.0.0',
      authorities: [{ authority_code: 'ET-MOR' }],
    } });

    service.importAuthorityCatalogue({
      catalogue_version: '1.0.0',
      authority_codes: ['ET-MOR'],
      reason: 'Import the selected official authority into this tenant registry.',
    }).subscribe((response) => {
      expect(response.data.imported_count).toBe(1);
      expect(response.data.statutory_activation).toBe(false);
    });
    const imported = http.expectOne('/api/v1/regulatory/authority-catalogue/import');
    expect(imported.request.method).toBe('POST');
    expect(imported.request.body).toEqual({
      catalogue_version: '1.0.0',
      authority_codes: ['ET-MOR'],
      reason: 'Import the selected official authority into this tenant registry.',
    });
    imported.flush({ data: {
      catalogue_id: 'ET-AUTHORITY-DISCOVERY',
      catalogue_version: '1.0.0',
      catalogue_sha256: 'a'.repeat(64),
      results: [{
        authority_code: 'ET-MOR',
        authority_id: 'authority-1',
        status: 'IMPORTED',
        event_key: 'ET-AUTHORITY-IMPORT:ET-AUTHORITY-DISCOVERY:1.0.0:ET-MOR',
      }],
      imported_count: 1,
      already_imported_count: 0,
      statutory_activation: false,
    } });
  });

  it('reads authority and instrument registers using bounded pagination', () => {
    service.listAuthorities().subscribe((response) => expect(response.data[0]?.id).toBe('authority-1'));
    const authorities = http.expectOne((request) => request.url === '/api/v1/regulatory/authorities'
      && request.params.get('page') === '1'
      && request.params.get('per_page') === '100');
    expect(authorities.request.method).toBe('GET');
    authorities.flush({ data: [{ id: 'authority-1' }], current_page: 1, last_page: 1, total: 1 });

    service.listInstruments().subscribe((response) => expect(response.data[0]?.id).toBe('instrument-1'));
    const instruments = http.expectOne((request) => request.url === '/api/v1/regulatory/instruments'
      && request.params.get('page') === '1'
      && request.params.get('per_page') === '100');
    expect(instruments.request.method).toBe('GET');
    instruments.flush({ data: [{ id: 'instrument-1' }], current_page: 1, last_page: 1, total: 1 });
  });

  it('registers an authority and captures an instrument against the returned tenant document reference', () => {
    service.createAuthority({ authority_code: 'ET-AUTH', official_domains: ['verified.gov.et'] })
      .subscribe((response) => expect(response).toEqual({ data: { id: 'authority-1' } }));
    const authority = http.expectOne('/api/v1/regulatory/authorities');
    expect(authority.request.method).toBe('POST');
    expect(authority.request.body.official_domains).toEqual(['verified.gov.et']);
    authority.flush({ data: { id: 'authority-1' } });

    service.createInstrument({
      authority_id: 'authority-1',
      source_document_reference: 'document-uuid',
      source_sha256: 'a'.repeat(64),
    }).subscribe((response) => expect(response).toEqual({ data: { id: 'instrument-1' } }));
    const instrument = http.expectOne('/api/v1/regulatory/instruments');
    expect(instrument.request.method).toBe('POST');
    expect(instrument.request.body.source_document_reference).toBe('document-uuid');
    instrument.flush({ data: { id: 'instrument-1' } });
  });

  it('keeps source-version, verification and clause commands bound to their instrument version', () => {
    service.listInstrumentVersions('instrument/1').subscribe((response) => expect(response.data).toHaveLength(1));
    const versions = http.expectOne('/api/v1/regulatory/instruments/instrument%2F1/versions?page=1&per_page=100');
    expect(versions.request.method).toBe('GET');
    versions.flush({ data: [{ id: 'version-1' }], current_page: 1, last_page: 1, total: 1 });

    service.addInstrumentVersion('instrument-1', { source_sha256: 'b'.repeat(64) }).subscribe();
    const addVersion = http.expectOne('/api/v1/regulatory/instruments/instrument-1/versions');
    expect(addVersion.request.method).toBe('POST');
    addVersion.flush({ data: { id: 'version-2' } });

    service.verifySource('version-2', { decision: 'VERIFIED' }).subscribe();
    const verify = http.expectOne('/api/v1/regulatory/instruments/version-2/verify-source');
    expect(verify.request.method).toBe('POST');
    verify.flush({ data: { id: 'verification-1' } });

    service.listClauses('version-2').subscribe((response) => expect(response.data).toHaveLength(0));
    const clauses = http.expectOne('/api/v1/regulatory/instruments/version-2/clauses?page=1&per_page=100');
    expect(clauses.request.method).toBe('GET');
    clauses.flush({ data: [], current_page: 1, last_page: 1, total: 0 });

    service.createClause('version-2', { clause_reference: 'Article 1' }).subscribe();
    const clause = http.expectOne('/api/v1/regulatory/instruments/version-2/clauses');
    expect(clause.request.method).toBe('POST');
    clause.flush({ data: { id: 'clause-1' } });
  });

  it('records applicability profiles and the complete proposal submission-review-approval command path', () => {
    service.listApplicabilityProfiles().subscribe((response) => expect(response.data).toHaveLength(0));
    const profiles = http.expectOne('/api/v1/regulatory/applicability-profiles?page=1&per_page=100');
    profiles.flush({ data: [], current_page: 1, last_page: 1, total: 0 });

    service.createApplicabilityProfile({ profile_code: 'ET-APPL-1' }).subscribe();
    const createProfile = http.expectOne('/api/v1/regulatory/applicability-profiles');
    expect(createProfile.request.method).toBe('POST');
    createProfile.flush({ data: { id: 'profile-1' } });

    service.listChangeProposals().subscribe((response) => expect(response.data).toHaveLength(0));
    const proposals = http.expectOne('/api/v1/regulatory/change-proposals?page=1&per_page=100');
    proposals.flush({ data: [], current_page: 1, last_page: 1, total: 0 });

    service.createChangeProposal({ proposal_code: 'ET-RULE-1' }).subscribe();
    const createProposal = http.expectOne('/api/v1/regulatory/change-proposals');
    expect(createProposal.request.method).toBe('POST');
    createProposal.flush({ data: { id: 'proposal-1' } });

    service.submitChangeProposal('proposal-1', 'Submit source-linked proposal for independent review.')
      .subscribe();
    const submit = http.expectOne('/api/v1/regulatory/change-proposals/proposal-1/submit');
    expect(submit.request.body.reason).toContain('independent review');
    submit.flush({ data: { id: 'proposal-1', status: 'UNDER_REVIEW' } });

    service.reviewChangeProposal('proposal-1', { decision: 'ACCEPT' }).subscribe();
    const review = http.expectOne('/api/v1/regulatory/change-proposals/proposal-1/review');
    expect(review.request.method).toBe('POST');
    review.flush({ data: { id: 'proposal-1', status: 'REVIEWED' } });

    service.approveChangeProposal('proposal-1', {
      approval_reference: 'COMPLIANCE-REF-1',
      reason: 'Separate compliance approval recorded.',
    }).subscribe();
    const approve = http.expectOne('/api/v1/regulatory/change-proposals/proposal-1/approve');
    expect(approve.request.method).toBe('POST');
    approve.flush({ data: { id: 'proposal-1', status: 'APPROVED' } });
  });

  it('registers obligations and appends occurrence evidence without losing the obligation identity', () => {
    service.listObligations().subscribe((response) => expect(response.data).toHaveLength(0));
    const obligations = http.expectOne('/api/v1/regulatory/obligations?page=1&per_page=100');
    obligations.flush({ data: [], current_page: 1, last_page: 1, total: 0 });

    service.createObligation({ obligation_code: 'ET-OBL-1' }).subscribe();
    const create = http.expectOne('/api/v1/regulatory/obligations');
    expect(create.request.method).toBe('POST');
    create.flush({ data: { id: 'obligation-1' } });

    service.recordObligationOccurrence('obligation-1', {
      period_key: '2026-12',
      due_date: '2026-12-31',
      status: 'SUBMITTED',
    }).subscribe();
    const occurrence = http.expectOne('/api/v1/regulatory/obligations/obligation-1/occurrences');
    expect(occurrence.request.method).toBe('POST');
    expect(occurrence.request.body.period_key).toBe('2026-12');
    occurrence.flush({ data: { id: 'occurrence-1' } });
  });

  it('loads and configures monitoring for one exact immutable instrument version', () => {
    service.getSourceMonitor('instrument-1', 'version-7').subscribe((response) => {
      expect(response.data.monitor?.monitor_status).toBe('ACTIVE');
      expect(response.data.observations).toHaveLength(1);
    });
    const read = http.expectOne('/api/v1/regulatory/instruments/instrument-1/versions/version-7/monitor');
    expect(read.request.method).toBe('GET');
    read.flush({ data: {
      monitor: { id: 'monitor-1', monitor_status: 'ACTIVE', interval_hours: 24 },
      observations: [{ id: 'observation-1', outcome: 'BASELINED' }],
    } });

    service.configureSourceMonitor('instrument-1', 'version-7', {
      enabled: false,
      interval_hours: 12,
      reason: 'Pause source checks while the authority endpoint is undergoing maintenance.',
    }).subscribe((response) => expect(response.data.monitor?.monitor_status).toBe('PAUSED'));
    const configure = http.expectOne('/api/v1/regulatory/instruments/instrument-1/versions/version-7/monitor');
    expect(configure.request.method).toBe('PUT');
    expect(configure.request.body).toEqual({
      enabled: false,
      interval_hours: 12,
      reason: 'Pause source checks while the authority endpoint is undergoing maintenance.',
    });
    configure.flush({ data: {
      monitor: { id: 'monitor-1', monitor_status: 'PAUSED', interval_hours: 12 },
      observations: [],
    } });
  });



  it('loads and imports pinned Ethiopia legal-source discovery entries only', () => {
    service.listLegalSourceCatalogue().subscribe((response) => {
      expect(response.data.catalogue_status).toBe('DISCOVERY_ONLY');
      expect(response.data.sources).toHaveLength(1);
      expect(response.data.sources[0]?.statutory_activation_status).toBe('NOT_ACTIVE');
    });
    const read = http.expectOne('/api/v1/regulatory/legal-source-catalogue');
    expect(read.request.method).toBe('GET');
    read.flush({ data: {
      catalogue_id: 'ET-LEGAL-SOURCE-DISCOVERY',
      catalogue_version: '1.0.0',
      catalogue_status: 'DISCOVERY_ONLY',
      country_code: 'ETH',
      source_register_path: 'docs/localization/ethiopia-legal-regulatory-register.md',
      source_register_git_blob_sha1: 'a'.repeat(40),
      entry_count: 1,
      catalogue_sha256: 'b'.repeat(64),
      policy: { import_creates_statutory_rules: false, automatic_statutory_activation: false },
      sources: [{
        source_code: 'ET-LEGAL-001',
        title: 'Income Tax Proclamation source',
        aliases: [],
        source_url: 'https://www.mor.gov.et/official-source.pdf',
        source_host: 'www.mor.gov.et',
        source_host_directory_authority_code: 'ET-MOR',
        source_kind: 'OFFICIAL_SOURCE_FILE_LINK',
        instrument_type: 'PROCLAMATION',
        related_identifiers: ['1395/2025'],
        source_register_sections: ['A. Income tax'],
        sector_codes: ['INCOME_TAX'],
        discovery_status: 'DISCOVERED',
        source_capture_status: 'NOT_CAPTURED',
        source_integrity_status: 'NOT_VERIFIED',
        official_source_verification_status: 'NOT_VERIFIED',
        legal_applicability_status: 'NOT_DETERMINED',
        statutory_activation_status: 'NOT_ACTIVE',
        rate_parameters: null,
        rule_payload: null,
        requires_private_source_capture: true,
        requires_independent_source_verification: true,
        tenant_import_status: 'NOT_IMPORTED',
      }],
    } });

    service.importLegalSourceCatalogue({
      catalogue_version: '1.0.0',
      source_codes: ['ET-LEGAL-001'],
      reason: 'Import this primary legal source reference into this tenant discovery register.',
    }).subscribe((response) => {
      expect(response.data.imported_count).toBe(1);
      expect(response.data.statutory_rules_created).toBe(false);
      expect(response.data.statutory_activation).toBe(false);
    });
    const importRequest = http.expectOne('/api/v1/regulatory/legal-source-catalogue/import');
    expect(importRequest.request.method).toBe('POST');
    expect(importRequest.request.body.source_codes).toEqual(['ET-LEGAL-001']);
    importRequest.flush({ data: {
      catalogue_id: 'ET-LEGAL-SOURCE-DISCOVERY',
      catalogue_version: '1.0.0',
      catalogue_sha256: 'b'.repeat(64),
      source_register_git_blob_sha1: 'a'.repeat(40),
      results: [{ source_code: 'ET-LEGAL-001', discovery_item_id: 'discovery-1', status: 'IMPORTED' }],
      imported_count: 1,
      already_imported_count: 0,
      discovery_only: true,
      statutory_rules_created: false,
      statutory_activation: false,
    } });
  });


});

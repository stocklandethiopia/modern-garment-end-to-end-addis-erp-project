import { ComponentFixture, TestBed } from '@angular/core/testing';
import { signal } from '@angular/core';
import { of, Subject, throwError } from 'rxjs';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { AuthSessionService } from '../../core/auth/auth-session.service';
import { RegulatoryWorkbenchService } from './regulatory-workbench.service';
import { RegulatoryWorkbenchComponent } from './regulatory-workbench.component';

function page<T>(data: T[]) {
  return { data, current_page: 1, last_page: 1, total: data.length };
}

const authority = {
  id: 'authority-1',
  authority_code: 'ET-AUTHORITY',
  authority_name: 'Verified Authority Record',
  authority_level: 'FEDERAL',
  jurisdiction_code: 'ET',
  official_domains: ['verified.gov.et'],
  status: 'ACTIVE',
};

const catalogue = {
  schema_version: '1.0.0',
  catalogue_id: 'ET-AUTHORITY-DISCOVERY',
  catalogue_version: '1.0.0',
  country_code: 'ET',
  status: 'DISCOVERY_ONLY',
  purpose: 'Test-only fixture derived from the pinned Ethiopia source register.',
  source_section: 'docs/localization/ethiopia-legal-regulatory-register.md#2-authority-directory-and-sector-coverage',
  source_files: [
    { path: 'docs/localization/ethiopia-legal-regulatory-register.md', git_blob_sha1: '769dd9b48cf95994ae9a2e9cbe8374dff946dbfd', role: 'Authority directory' },
    { path: 'docs/localization/ethiopia.md', git_blob_sha1: '63842bbcf94086a5765fd44f5cecef0a98d18d74', role: 'Localization controls' },
  ],
  import_policy: {
    explicit_selection_required: true,
    selection_limit: 11,
    requires_regulatory_manage_authorities: true,
    import_creates_authority_registry_records_only: true,
    legal_instruments_created: false,
    statutory_rules_created: false,
    statutory_activation: false,
    source_verification: false,
    auto_seed: false,
    idempotency_fields: ['tenant_id', 'catalogue_id', 'catalogue_version', 'authority_code'],
    replay_policy: 'Replay returns the original tenant import receipt.',
  },
  authority_level_mapping: { value: 'OTHER', reason: 'The source documents do not classify the runtime enum.' },
  source_hierarchy_mapping: { value: 1, reason: 'Source directory only; no instrument is verified.' },
  authorities: [{
    authority_code: 'ET-MOR',
    authority_name: 'Ministry of Revenues',
    authority_level: 'OTHER',
    authority_level_mapping_note: 'The source register does not assign a runtime authority-level enum.',
    jurisdiction_code: 'ET',
    official_website_url: 'https://www.mor.gov.et/',
    official_domains: ['mor.gov.et', 'justice.gov.et'],
    sector_codes: ['FEDERAL_REVENUE'],
    source_hierarchy_level: 1,
    official_starting_points: ['https://www.mor.gov.et/', 'https://justice.gov.et/en/sector/revenue/'],
    tenant_import_status: 'NOT_IMPORTED' as const,
    tenant_authority_id: null,
  }],
  sectors: [],
  unresolved_scope: [{
    scope_code: 'ESTABLISHMENT_LOCAL_AUTHORITIES',
    description: 'Local authorities require establishment-specific research.',
    status: 'REQUIRES_ESTABLISHMENT_CONTEXT',
    importable: false,
  }],
  catalogue_sha256: 'a'.repeat(64),
};


const legalCatalogue = {
  catalogue_id: 'ET-LEGAL-SOURCE-DISCOVERY',
  catalogue_version: '1.0.0',
  catalogue_status: 'DISCOVERY_ONLY' as const,
  country_code: 'ETH' as const,
  source_register_path: 'docs/localization/ethiopia-legal-regulatory-register.md',
  source_register_git_blob_sha1: 'b'.repeat(40),
  entry_count: 1,
  catalogue_sha256: 'c'.repeat(64),
  policy: {
    source_register_is_research_input: true,
    catalogue_entries_are_legal_instruments: false,
    import_creates_statutory_rules: false,
    import_performs_legal_applicability: false,
    automatic_statutory_activation: false,
    rates_thresholds_and_calculation_payloads_are_never_seeded: true,
  },
  sources: [{
    source_code: 'ET-LEGAL-001',
    title: 'Income Tax Amendment Proclamation source',
    aliases: [],
    source_url: 'https://www.mor.gov.et/official-source.pdf',
    source_host: 'www.mor.gov.et',
    source_host_directory_authority_code: 'ET-MOR',
    source_kind: 'OFFICIAL_SOURCE_FILE_LINK',
    instrument_type: 'PROCLAMATION',
    related_identifiers: ['1395/2025'],
    source_register_sections: ['A. Income tax, employment tax and digital content creator income'],
    sector_codes: ['INCOME_TAX', 'PAYROLL'],
    discovery_status: 'DISCOVERED' as const,
    source_capture_status: 'NOT_CAPTURED' as const,
    source_integrity_status: 'NOT_VERIFIED' as const,
    official_source_verification_status: 'NOT_VERIFIED' as const,
    legal_applicability_status: 'NOT_DETERMINED' as const,
    statutory_activation_status: 'NOT_ACTIVE' as const,
    rate_parameters: null,
    rule_payload: null,
    requires_private_source_capture: true as const,
    requires_independent_source_verification: true as const,
    tenant_import_status: 'NOT_IMPORTED' as const,
    tenant_discovery_item_id: null,
    tenant_imported_at: null,
  }],
};

describe('RegulatoryWorkbenchComponent', () => {
  let fixture: ComponentFixture<RegulatoryWorkbenchComponent>;
  let tenantState: ReturnType<typeof signal>;
  let api: {
    listAuthorities: ReturnType<typeof vi.fn>;
    listInstruments: ReturnType<typeof vi.fn>;
    listApplicabilityProfiles: ReturnType<typeof vi.fn>;
    listChangeProposals: ReturnType<typeof vi.fn>;
    listObligations: ReturnType<typeof vi.fn>;
    listInstrumentVersions: ReturnType<typeof vi.fn>;
    listAuthorityCatalogue: ReturnType<typeof vi.fn>;
    importAuthorityCatalogue: ReturnType<typeof vi.fn>;
    listLegalSourceCatalogue: ReturnType<typeof vi.fn>;
    importLegalSourceCatalogue: ReturnType<typeof vi.fn>;
    createAuthority: ReturnType<typeof vi.fn>;
    createInstrument: ReturnType<typeof vi.fn>;
    addInstrumentVersion: ReturnType<typeof vi.fn>;
    uploadStatutorySource: ReturnType<typeof vi.fn>;
  };

  beforeEach(() => {
    tenantState = signal({
      id: 'tenant-1',
      code: 'TEST-ET',
      name: 'Regulatory Test Tenant',
      locale: 'en',
      timezone: 'Africa/Addis_Ababa',
      membership_role: 'OWNER',
    });
    api = {
      listAuthorities: vi.fn(() => of(page([authority]))),
      listInstruments: vi.fn(() => of(page([]))),
      listApplicabilityProfiles: vi.fn(() => of(page([]))),
      listChangeProposals: vi.fn(() => of(page([]))),
      listObligations: vi.fn(() => of(page([]))),
      listInstrumentVersions: vi.fn(() => of(page([]))),
      listAuthorityCatalogue: vi.fn(() => of({ data: catalogue })),
      importAuthorityCatalogue: vi.fn((input: { catalogue_version: string; authority_codes: string[]; reason: string }) => of({ data: {
        catalogue_id: 'ET-AUTHORITY-DISCOVERY',
        catalogue_version: input.catalogue_version,
        catalogue_sha256: 'a'.repeat(64),
        results: input.authority_codes.map((authorityCode) => ({
          authority_code: authorityCode,
          authority_id: 'tenant-authority-1',
          status: 'IMPORTED' as const,
          event_key: 'ET-AUTHORITY-IMPORT:ET-AUTHORITY-DISCOVERY:1.0.0:'+authorityCode,
        })),
        imported_count: input.authority_codes.length,
        already_imported_count: 0,
        statutory_activation: false as const,
      } })),
      listLegalSourceCatalogue: vi.fn(() => of({ data: legalCatalogue })),
      importLegalSourceCatalogue: vi.fn((input: { catalogue_version: string; source_codes: string[]; reason: string }) => of({ data: {
        catalogue_id: legalCatalogue.catalogue_id,
        catalogue_version: input.catalogue_version,
        catalogue_sha256: legalCatalogue.catalogue_sha256,
        source_register_git_blob_sha1: legalCatalogue.source_register_git_blob_sha1,
        results: input.source_codes.map((sourceCode) => ({
          source_code: sourceCode,
          discovery_item_id: 'discovery-item-1',
          status: 'IMPORTED' as const,
        })),
        imported_count: input.source_codes.length,
        already_imported_count: 0,
        discovery_only: true as const,
        statutory_rules_created: false as const,
        statutory_activation: false as const,
      } })),
      createAuthority: vi.fn(() => of({ data: authority })),
      createInstrument: vi.fn(() => of({ data: { id: 'instrument-1' } })),
      addInstrumentVersion: vi.fn(() => of({ data: { id: 'version-1' } })),
      uploadStatutorySource: vi.fn((file: File) => of({ data: {
        id: 'document-source-1',
        document_code: 'ET-STAT-SOURCE-1',
        original_filename: file.name,
        media_type: file.type,
        byte_size: file.size,
        sha256: 'b'.repeat(64),
        classification_status: 'PENDING',
        access_classification: 'RESTRICTED',
        uploaded_at: '2026-12-02T00:00:00Z',
      } })),
    };

    TestBed.configureTestingModule({
      imports: [RegulatoryWorkbenchComponent],
      providers: [
        { provide: AuthSessionService, useValue: { activeTenant: tenantState.asReadonly() } },
        { provide: RegulatoryWorkbenchService, useValue: api },
      ],
    });
    fixture = TestBed.createComponent(RegulatoryWorkbenchComponent);
  });

  afterEach(() => {
    fixture.destroy();
  });

  it('loads the pinned authority catalogue and imports only explicitly selected tenant entries', () => {
    fixture.detectChanges();

    expect(api.listAuthorityCatalogue).toHaveBeenCalledOnce();
    expect(fixture.componentInstance.authorityCatalogue()?.catalogue_sha256).toBe('a'.repeat(64));
    expect(fixture.nativeElement.textContent).toContain('Ethiopia authority catalogue');
    expect(fixture.nativeElement.textContent).toContain('Local authorities require establishment-specific research.');

    fixture.componentInstance.toggleAuthorityCatalogueSelection('ET-MOR', {
      target: { checked: true },
    } as unknown as Event);
    fixture.componentInstance.setAuthorityCatalogueReason({
      target: { value: 'Import this official source-directory authority into the active tenant registry.' },
    } as unknown as Event);

    fixture.componentInstance.importSelectedAuthorityEntries();

    expect(api.importAuthorityCatalogue).toHaveBeenCalledWith({
      catalogue_version: '1.0.0',
      authority_codes: ['ET-MOR'],
      reason: 'Import this official source-directory authority into the active tenant registry.',
    });
    expect(fixture.componentInstance.selectedAuthorityCodes()).toEqual([]);
    expect(fixture.componentInstance.successMessage()).toContain('1 authority entry imported');
    expect(fixture.componentInstance.successMessage()).toContain('No legal instrument or statutory rule was activated.');
  });

  it('discards a delayed authority import result after the active tenant changes', () => {
    const pending = new Subject<{ data: {
      catalogue_id: string;
      catalogue_version: string;
      catalogue_sha256: string;
      results: Array<{ authority_code: string; authority_id: string | null; status: 'IMPORTED' | 'ALREADY_IMPORTED'; event_key: string }>;
      imported_count: number;
      already_imported_count: number;
      statutory_activation: false;
    } }>();
    api.importAuthorityCatalogue.mockReturnValueOnce(pending.asObservable());
    fixture.detectChanges();

    fixture.componentInstance.toggleAuthorityCatalogueSelection('ET-MOR', {
      target: { checked: true },
    } as unknown as Event);
    fixture.componentInstance.setAuthorityCatalogueReason({
      target: { value: 'Import the chosen official authority into the current tenant.' },
    } as unknown as Event);
    fixture.componentInstance.importSelectedAuthorityEntries();
    expect(fixture.componentInstance.authorityCatalogueImporting()).toBe(true);

    tenantState.set({
      id: 'tenant-2',
      code: 'TEST-ET-2',
      name: 'Second Regulatory Test Tenant',
      locale: 'en',
      timezone: 'Africa/Addis_Ababa',
      membership_role: 'OWNER',
    });
    fixture.detectChanges();
    pending.next({
      data: {
        catalogue_id: 'ET-AUTHORITY-DISCOVERY',
        catalogue_version: '1.0.0',
        catalogue_sha256: 'a'.repeat(64),
        results: [],
        imported_count: 1,
        already_imported_count: 0,
        statutory_activation: false,
      },
    });
    pending.complete();

    expect(fixture.componentInstance.successMessage()).toBe('');
    expect(fixture.componentInstance.authorityCatalogueImporting()).toBe(false);
    expect(fixture.componentInstance.selectedAuthorityCodes()).toEqual([]);
  });


  it('blocks legal-source imports when a catalogue version has conflicting tenant content', () => {
    api.listLegalSourceCatalogue.mockReturnValueOnce(of({ data: {
      ...legalCatalogue,
      sources: legalCatalogue.sources.map((source) => ({
        ...source,
        tenant_import_status: 'CONTENT_CONFLICT' as const,
      })),
    } }));

    fixture.detectChanges();

    const checkbox = fixture.nativeElement.querySelector('#legal-source-ET-LEGAL-001') as HTMLInputElement;
    expect(checkbox.disabled).toBe(true);
    expect(fixture.nativeElement.textContent).toContain('Version conflict');
    expect(fixture.nativeElement.textContent).toContain('Publish a new catalogue version');
  });

  it('loads and imports selected Ethiopia legal-source discovery entries without creating legal rules', () => {
    fixture.detectChanges();

    expect(api.listLegalSourceCatalogue).toHaveBeenCalledOnce();
    expect(fixture.componentInstance.legalSourceCatalogue()?.catalogue_sha256).toBe('c'.repeat(64));
    expect(fixture.nativeElement.textContent).toContain('Ethiopia legal-source discovery catalogue');
    expect(fixture.nativeElement.textContent).toContain('NOT VERIFIED');
    expect(fixture.nativeElement.textContent).toContain('not a legal-issuer determination');

    fixture.componentInstance.toggleLegalSourceSelection('ET-LEGAL-001', {
      target: { checked: true },
    } as unknown as Event);
    fixture.componentInstance.setLegalSourceImportReason({
      target: { value: 'Import this primary legal-source reference into the tenant discovery register.' },
    } as unknown as Event);
    fixture.componentInstance.importSelectedLegalSources();

    expect(api.importLegalSourceCatalogue).toHaveBeenCalledWith({
      catalogue_version: '1.0.0',
      source_codes: ['ET-LEGAL-001'],
      reason: 'Import this primary legal-source reference into the tenant discovery register.',
    });
    expect(fixture.componentInstance.selectedLegalSourceCodes()).toEqual([]);
    expect(fixture.componentInstance.successMessage()).toContain('1 legal-source discovery entry imported');
    expect(fixture.componentInstance.successMessage()).toContain('No source was verified');
  });

  it('formats legal-source dates in Gregorian and Ethiopian calendars for the active tenant', () => {
    fixture.detectChanges();
    expect(fixture.componentInstance.displayDateRange('2026-09-11', null)).toContain('Meskerem 2019');
    expect(fixture.componentInstance.displayCalendarDate('not-a-date')).toContain('Unparsed date');
    expect(fixture.componentInstance.displayTimeZone()).toBe('Africa/Addis_Ababa');
  });

  it('uploads authoritative source bytes and fills the instrument UUID and server SHA-256', () => {
    fixture.detectChanges();
    const file = new File(['statutory bytes'], 'gazette.pdf', { type: 'application/pdf' });
    fixture.componentInstance.uploadInstrumentSource({
      target: { files: [file], value: 'C:\\fakepath\\gazette.pdf' },
    } as unknown as Event);

    expect(api.uploadStatutorySource).toHaveBeenCalledWith(file);
    expect(fixture.componentInstance.instrumentForm.controls.source_document_reference.value).toBe('document-source-1');
    expect(fixture.componentInstance.instrumentForm.controls.source_sha256.value).toBe('b'.repeat(64));
    expect(fixture.componentInstance.instrumentSourceUpload()?.access_classification).toBe('RESTRICTED');
    expect(fixture.componentInstance.instrumentSourceUploading()).toBe(false);
  });

  it('discards a delayed version upload when the selected instrument changes', () => {
    fixture.detectChanges();
    const pending = new Subject<{ data: {
      id: string;
      document_code: string;
      original_filename: string;
      media_type: string;
      byte_size: number;
      sha256: string;
      classification_status: string;
      access_classification: string;
      uploaded_at: string;
    } }>();
    api.uploadStatutorySource.mockReturnValueOnce(pending.asObservable());
    fixture.componentInstance.selectedInstrument.set({
      id: 'instrument-1',
      authority_id: 'authority-1',
      authority_code: 'ET-AUTHORITY',
      authority_name: 'Verified Authority Record',
      instrument_code: 'ET-LAW-1',
      instrument_type: 'PROCLAMATION',
      instrument_number: '1',
      title: 'First statute',
      jurisdiction_code: 'ET',
      status: 'ACTIVE',
      published_on: null,
    });

    const file = new File(['version bytes'], 'version.pdf', { type: 'application/pdf' });
    fixture.componentInstance.uploadVersionSource({
      target: { files: [file], value: 'C:\\fakepath\\version.pdf' },
    } as unknown as Event);
    expect(fixture.componentInstance.versionSourceUploading()).toBe(true);

    fixture.componentInstance.selectInstrument({
      id: 'instrument-2',
      authority_id: 'authority-1',
      authority_code: 'ET-AUTHORITY',
      authority_name: 'Verified Authority Record',
      instrument_code: 'ET-LAW-2',
      instrument_type: 'PROCLAMATION',
      instrument_number: '2',
      title: 'Second statute',
      jurisdiction_code: 'ET',
      status: 'ACTIVE',
      published_on: null,
    });
    fixture.componentInstance.versionForm.patchValue({
      source_document_reference: '',
      source_sha256: '',
    });

    pending.next({ data: {
      id: 'stale-document',
      document_code: 'ET-STAT-SOURCE-STALE',
      original_filename: file.name,
      media_type: file.type,
      byte_size: file.size,
      sha256: 'c'.repeat(64),
      classification_status: 'PENDING',
      access_classification: 'RESTRICTED',
      uploaded_at: '2026-12-02T00:00:00Z',
    } });
    pending.complete();

    expect(fixture.componentInstance.versionSourceUpload()).toBeNull();
    expect(fixture.componentInstance.versionForm.controls.source_document_reference.value).toBe('');
    expect(fixture.componentInstance.versionForm.controls.source_sha256.value).toBe('');
  });

  it('discards a delayed instrument upload after the active tenant changes', () => {
    fixture.detectChanges();
    const pending = new Subject<{ data: {
      id: string;
      document_code: string;
      original_filename: string;
      media_type: string;
      byte_size: number;
      sha256: string;
      classification_status: string;
      access_classification: string;
      uploaded_at: string;
    } }>();
    api.uploadStatutorySource.mockReturnValueOnce(pending.asObservable());

    const file = new File(['tenant source bytes'], 'tenant-source.pdf', { type: 'application/pdf' });
    fixture.componentInstance.uploadInstrumentSource({
      target: { files: [file], value: 'C:\\fakepath\\tenant-source.pdf' },
    } as unknown as Event);
    expect(fixture.componentInstance.instrumentSourceUploading()).toBe(true);

    tenantState.set({
      id: 'tenant-2',
      code: 'TEST-ET-2',
      name: 'Second Regulatory Test Tenant',
      locale: 'en',
      timezone: 'Africa/Addis_Ababa',
      membership_role: 'OWNER',
    });
    fixture.detectChanges();

    pending.next({ data: {
      id: 'other-tenant-document',
      document_code: 'ET-STAT-SOURCE-OTHER-TENANT',
      original_filename: file.name,
      media_type: file.type,
      byte_size: file.size,
      sha256: 'd'.repeat(64),
      classification_status: 'PENDING',
      access_classification: 'RESTRICTED',
      uploaded_at: '2026-12-02T00:00:00Z',
    } });
    pending.complete();

    expect(fixture.componentInstance.instrumentSourceUpload()).toBeNull();
    expect(fixture.componentInstance.instrumentForm.controls.source_document_reference.value).toBe('');
    expect(fixture.componentInstance.instrumentForm.controls.source_sha256.value).toBe('');
  });

  it('does not register a source document that was not uploaded in the current form session', () => {
    fixture.detectChanges();
    fixture.componentInstance.instrumentForm.patchValue({
      authority_id: 'authority-1',
      instrument_code: 'TEST-LAW',
      instrument_number: '1',
      title: 'Synthetic legal source',
      source_document_reference: 'arbitrary-document-id',
      source_sha256: 'a'.repeat(64),
      source_observed_at: '2026-12-02T12:00',
      effective_from: '2026-12-02',
      version_note: 'Synthetic source version note.',
      reason: 'Test that arbitrary UUID/hash pairs cannot bypass the private upload workflow.',
    });

    fixture.componentInstance.createInstrument();

    expect(api.uploadStatutorySource).not.toHaveBeenCalled();
    expect(api.createInstrument).not.toHaveBeenCalled();
    expect(fixture.componentInstance.errorMessage()).toContain('Upload the authoritative source file');
  });

  it('does not append a source version unless its bytes were uploaded in this selected form session', () => {
    fixture.detectChanges();
    fixture.componentInstance.selectedInstrument.set({
      id: 'instrument-1',
      authority_id: 'authority-1',
      authority_code: 'ET-AUTHORITY',
      authority_name: 'Verified Authority Record',
      instrument_code: 'ET-LAW',
      instrument_type: 'PROCLAMATION',
      instrument_number: '1',
      title: 'Test statute',
      jurisdiction_code: 'ET',
      status: 'ACTIVE',
      published_on: null,
    });
    fixture.componentInstance.versionForm.patchValue({
      source_document_reference: 'arbitrary-document-id',
      source_sha256: 'a'.repeat(64),
      source_observed_at: '2026-12-02T12:00',
      effective_from: '2026-12-02',
      version_note: 'A sufficiently detailed source version note.',
      reason: 'Ensure source versions cannot bypass private upload intake.',
    });

    fixture.componentInstance.addVersion();

    expect(api.addInstrumentVersion).not.toHaveBeenCalled();
    expect(fixture.componentInstance.errorMessage()).toContain('Upload the new source-version bytes');
  });

  it('loads and displays active-tenant authorities and the complete workbench navigation', () => {
    fixture.detectChanges();

    expect(api.listAuthorities).toHaveBeenCalledOnce();
    expect(api.listInstruments).toHaveBeenCalledOnce();
    expect(api.listApplicabilityProfiles).toHaveBeenCalledOnce();
    expect(api.listChangeProposals).toHaveBeenCalledOnce();
    expect(api.listObligations).toHaveBeenCalledOnce();

    const text = fixture.nativeElement.textContent as string;
    expect(text).toContain('Regulatory source governance');
    expect(text).toContain('Verified Authority Record');
    expect(text).toContain('Authorities');
    expect(text).toContain('Instruments');
    expect(text).toContain('Applicability');
    expect(text).toContain('Rule proposals');
    expect(text).toContain('Obligations');
    expect(text).toContain('does not activate a statutory rule');
  });

  it('records an authority with normalized official domains and reloads the tenant register', () => {
    api.listAuthorities
      .mockReturnValueOnce(of(page([authority])))
      .mockReturnValueOnce(of(page([authority, {
        ...authority,
        id: 'authority-2',
        authority_code: 'ET-SECOND',
        authority_name: 'Second Authority',
        official_domains: ['second.gov.et'],
      }])));

    fixture.detectChanges();
    fixture.componentInstance.authorityForm.patchValue({
      authority_code: 'ET-SECOND',
      authority_name: 'Second Authority',
      authority_level: 'FEDERAL',
      jurisdiction_code: 'ET',
      official_website_url: 'https://second.gov.et',
      official_domains_text: ' SECOND.GOV.ET, second.gov.et ',
      sector_codes_text: 'TAX, CUSTOMS',
      source_hierarchy_level: 1,
      reason: 'Register the confirmed authority for tenant regulatory source management.',
    });

    fixture.componentInstance.createAuthority();

    expect(api.createAuthority).toHaveBeenCalledWith(expect.objectContaining({
      authority_code: 'ET-SECOND',
      authority_name: 'Second Authority',
      official_domains: ['second.gov.et', 'second.gov.et'],
      sector_codes: ['TAX', 'CUSTOMS'],
      jurisdiction_code: 'ET',
    }));
    expect(fixture.componentInstance.authorities()).toHaveLength(2);
    fixture.detectChanges();
    expect(fixture.nativeElement.textContent).toContain('Second Authority');
  });

  it('does not render another tenant registry when there is no active tenant', () => {
    tenantState.set(null);
    fixture.detectChanges();

    expect(api.listAuthorities).not.toHaveBeenCalled();
    expect(fixture.componentInstance.authorities()).toEqual([]);
  });

  it('surfaces denied registry access instead of bypassing tenant capabilities', () => {
    api.listAuthorities.mockReturnValue(throwError(() => ({ status: 403 })));
    fixture.detectChanges();

    expect(fixture.componentInstance.errorMessage()).toContain('tenant role');
    expect(fixture.nativeElement.textContent).toContain('tenant role');
  });
});

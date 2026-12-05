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

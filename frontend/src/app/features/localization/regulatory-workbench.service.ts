import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

export interface RegulatoryPage<T> {
  data: T[];
  current_page: number;
  last_page: number;
  total: number;
}

export interface UploadedStatutorySource {
  id: string;
  document_code: string;
  original_filename: string;
  media_type: string;
  byte_size: number;
  sha256: string;
  classification_status: string;
  access_classification: string;
  uploaded_at: string;
}

export interface AuthorityCatalogueEntry {
  authority_code: string;
  authority_name: string;
  authority_level: string;
  authority_level_mapping_note: string;
  jurisdiction_code: string;
  official_website_url: string;
  official_domains: string[];
  sector_codes: string[];
  source_hierarchy_level: number;
  official_starting_points: string[];
  tenant_import_status?: 'NOT_IMPORTED' | 'IMPORTED';
  tenant_authority_id?: string | null;
}

export interface AuthorityCatalogueSector {
  sector_code: string;
  sector_label: string;
  authority_codes: string[];
  erp_domains: string[];
  starting_points: string[];
  resolution_state?: string;
  notes?: string;
}

export interface AuthorityCatalogue {
  schema_version: string;
  catalogue_id: string;
  catalogue_version: string;
  country_code: string;
  status: string;
  purpose: string;
  source_section: string;
  source_files: Array<{ path: string; git_blob_sha1: string; role: string }>;
  import_policy: {
    explicit_selection_required: boolean;
    selection_limit: number;
    requires_regulatory_manage_authorities: boolean;
    import_creates_authority_registry_records_only: boolean;
    legal_instruments_created: boolean;
    statutory_rules_created: boolean;
    statutory_activation: boolean;
    source_verification: boolean;
    auto_seed: boolean;
    idempotency_fields: string[];
    replay_policy: string;
  };
  authority_level_mapping: { value: string; reason: string };
  source_hierarchy_mapping: { value: number; reason: string };
  authorities: AuthorityCatalogueEntry[];
  sectors: AuthorityCatalogueSector[];
  unresolved_scope: Array<{ scope_code: string; description: string; status: string; importable: boolean }>;
  catalogue_sha256: string;
}


export interface LegalSourceDiscoveryEntry {
  source_code: string;
  title: string;
  aliases: string[];
  source_url: string;
  source_host: string;
  source_host_directory_authority_code: string | null;
  source_kind: 'OFFICIAL_SOURCE_FILE_LINK' | 'OFFICIAL_SOURCE_INDEX' | 'OFFICIAL_CATALOGUE_RECORD';
  instrument_type: string;
  related_identifiers: string[];
  source_register_sections: string[];
  sector_codes: string[];
  discovery_status: 'DISCOVERED';
  source_capture_status: 'NOT_CAPTURED';
  source_integrity_status: 'NOT_VERIFIED';
  official_source_verification_status: 'NOT_VERIFIED';
  legal_applicability_status: 'NOT_DETERMINED';
  statutory_activation_status: 'NOT_ACTIVE';
  rate_parameters: null;
  rule_payload: null;
  requires_private_source_capture: true;
  requires_independent_source_verification: true;
  tenant_import_status?: 'NOT_IMPORTED' | 'IMPORTED' | 'CONTENT_CONFLICT';
  tenant_discovery_item_id?: string | null;
  tenant_imported_at?: string | null;
}

export interface LegalSourceDiscoveryCatalogue {
  catalogue_id: string;
  catalogue_version: string;
  catalogue_status: 'DISCOVERY_ONLY';
  country_code: 'ETH';
  source_register_path: string;
  source_register_git_blob_sha1: string;
  entry_count: number;
  catalogue_sha256: string;
  policy: Record<string, boolean>;
  sources: LegalSourceDiscoveryEntry[];
}

export interface RegulatoryAuthority {
  id: string;
  authority_code: string;
  authority_name: string;
  authority_level: string;
  jurisdiction_code: string;
  official_domains: string[] | string;
  status: string;
}

export interface RegulatoryInstrument {
  id: string;
  authority_id: string;
  authority_code: string;
  authority_name: string;
  instrument_code: string;
  instrument_type: string;
  instrument_number: string;
  title: string;
  jurisdiction_code: string;
  status: string;
  published_on: string | null;
}

export interface RegulatoryInstrumentVersion {
  id: string;
  instrument_id: string;
  version_number: number;
  source_document_reference: string;
  source_sha256: string;
  source_url: string | null;
  source_observed_at: string;
  publication_date: string | null;
  effective_from: string;
  effective_to: string | null;
  source_language_code: string;
  version_note: string;
}

export interface RegulatoryClause {
  id: string;
  instrument_version_id: string;
  clause_reference: string;
  clause_heading: string | null;
  source_page: number | null;
  excerpt_text: string;
  language_code: string;
}

export interface RegulatoryApplicabilityProfile {
  id: string;
  profile_code: string;
  instrument_version_id: string;
  clause_id: string | null;
  legal_entity_id: string | null;
  business_site_id: string | null;
  jurisdiction_code: string;
  determination: string;
  basis_summary: string;
  effective_from: string;
  effective_to: string | null;
  reviewed_at: string;
}

export interface RegulatoryChangeProposal {
  id: string;
  proposal_code: string;
  title: string;
  proposal_type: string;
  rule_domain: string;
  rule_code: string;
  status: string;
  effective_from: string;
  effective_to: string | null;
}



export interface RegulatorySourceMonitor {
  id: string;
  monitor_status: 'ACTIVE' | 'PAUSED' | 'REVIEW_REQUIRED';
  interval_hours: number;
  next_check_at: string | null;
  last_checked_at: string | null;
  last_observation_outcome: 'BASELINED' | 'UNCHANGED' | 'CHANGED' | 'NOT_MODIFIED' | 'UNAVAILABLE' | 'ERROR' | null;
  last_response_sha256: string | null;
  change_detected_at: string | null;
  consecutive_failures: number;
}

export interface RegulatorySourceMonitorObservation {
  id: string;
  observation_sequence: number;
  checked_at: string;
  outcome: 'BASELINED' | 'UNCHANGED' | 'CHANGED' | 'NOT_MODIFIED' | 'UNAVAILABLE' | 'ERROR';
  http_status: number | null;
  response_sha256: string | null;
  response_bytes: number;
  error_code: string | null;
  error_summary: string | null;
}

export interface RegulatorySourceMonitorSnapshot {
  monitor: RegulatorySourceMonitor | null;
  observations: RegulatorySourceMonitorObservation[];
}

export interface RegulatoryObligation {
  id: string;
  obligation_code: string;
  title: string;
  description: string;
  status: string;
  responsible_role_code: string;
  frequency_code: string;
  effective_from: string;
  effective_to: string | null;
}

@Injectable({ providedIn: 'root' })
export class RegulatoryWorkbenchService {
  private readonly http = inject(HttpClient);
  private readonly root = '/api/v1/regulatory';

  private pageParams(): HttpParams {
    return new HttpParams().set('page', '1').set('per_page', '100');
  }

  uploadStatutorySource(file: File): Observable<{ data: UploadedStatutorySource }> {
    const body = new FormData();
    body.append('file', file, file.name);
    return this.http.post<{ data: UploadedStatutorySource }>(this.root + '/source-documents/upload', body);
  }

  listAuthorityCatalogue(): Observable<{ data: AuthorityCatalogue }> {
    return this.http.get<{ data: AuthorityCatalogue }>(this.root + '/authority-catalogue');
  }

  importAuthorityCatalogue(input: {
    catalogue_version: string;
    authority_codes: string[];
    reason: string;
  }): Observable<{ data: {
    catalogue_id: string;
    catalogue_version: string;
    catalogue_sha256: string;
    results: Array<{ authority_code: string; authority_id: string | null; status: 'IMPORTED' | 'ALREADY_IMPORTED'; event_key: string }>;
    imported_count: number;
    already_imported_count: number;
    statutory_activation: false;
  } }> {
    return this.http.post<{ data: {
      catalogue_id: string;
      catalogue_version: string;
      catalogue_sha256: string;
      results: Array<{ authority_code: string; authority_id: string | null; status: 'IMPORTED' | 'ALREADY_IMPORTED'; event_key: string }>;
      imported_count: number;
      already_imported_count: number;
      statutory_activation: false;
    } }>(this.root + '/authority-catalogue/import', input);
  }


  listLegalSourceCatalogue(): Observable<{ data: LegalSourceDiscoveryCatalogue }> {
    return this.http.get<{ data: LegalSourceDiscoveryCatalogue }>(this.root + '/legal-source-catalogue');
  }

  importLegalSourceCatalogue(input: {
    catalogue_version: string;
    source_codes: string[];
    reason: string;
  }): Observable<{ data: {
    catalogue_id: string;
    catalogue_version: string;
    catalogue_sha256: string;
    source_register_git_blob_sha1: string;
    results: Array<{ source_code: string; discovery_item_id: string; status: 'IMPORTED' | 'ALREADY_IMPORTED' }>;
    imported_count: number;
    already_imported_count: number;
    discovery_only: true;
    statutory_rules_created: false;
    statutory_activation: false;
  } }> {
    return this.http.post<{ data: {
      catalogue_id: string;
      catalogue_version: string;
      catalogue_sha256: string;
      source_register_git_blob_sha1: string;
      results: Array<{ source_code: string; discovery_item_id: string; status: 'IMPORTED' | 'ALREADY_IMPORTED' }>;
      imported_count: number;
      already_imported_count: number;
      discovery_only: true;
      statutory_rules_created: false;
      statutory_activation: false;
    } }>(this.root + '/legal-source-catalogue/import', input);
  }

  listAuthorities(): Observable<RegulatoryPage<RegulatoryAuthority>> {
    return this.http.get<RegulatoryPage<RegulatoryAuthority>>(this.root + '/authorities', { params: this.pageParams() });
  }

  createAuthority(input: Record<string, unknown>): Observable<unknown> {
    return this.http.post(this.root + '/authorities', input);
  }

  listInstruments(): Observable<RegulatoryPage<RegulatoryInstrument>> {
    return this.http.get<RegulatoryPage<RegulatoryInstrument>>(this.root + '/instruments', { params: this.pageParams() });
  }

  createInstrument(input: Record<string, unknown>): Observable<unknown> {
    return this.http.post(this.root + '/instruments', input);
  }

  listInstrumentVersions(instrumentId: string): Observable<RegulatoryPage<RegulatoryInstrumentVersion>> {
    return this.http.get<RegulatoryPage<RegulatoryInstrumentVersion>>(
      this.root + '/instruments/' + encodeURIComponent(instrumentId) + '/versions',
      { params: this.pageParams() },
    );
  }

  addInstrumentVersion(instrumentId: string, input: Record<string, unknown>): Observable<unknown> {
    return this.http.post(this.root + '/instruments/' + encodeURIComponent(instrumentId) + '/versions', input);
  }

  verifySource(versionId: string, input: Record<string, unknown>): Observable<unknown> {
    return this.http.post(this.root + '/instruments/' + encodeURIComponent(versionId) + '/verify-source', input);
  }


  getSourceMonitor(instrumentId: string, versionId: string): Observable<{ data: RegulatorySourceMonitorSnapshot }> {
    return this.http.get<{ data: RegulatorySourceMonitorSnapshot }>(
      this.root + '/instruments/' + encodeURIComponent(instrumentId)
        + '/versions/' + encodeURIComponent(versionId) + '/monitor',
    );
  }

  configureSourceMonitor(
    instrumentId: string,
    versionId: string,
    input: { enabled: boolean; interval_hours: number; reason: string },
  ): Observable<{ data: RegulatorySourceMonitorSnapshot }> {
    return this.http.put<{ data: RegulatorySourceMonitorSnapshot }>(
      this.root + '/instruments/' + encodeURIComponent(instrumentId)
        + '/versions/' + encodeURIComponent(versionId) + '/monitor',
      input,
    );
  }

  listClauses(versionId: string): Observable<RegulatoryPage<RegulatoryClause>> {
    return this.http.get<RegulatoryPage<RegulatoryClause>>(
      this.root + '/instruments/' + encodeURIComponent(versionId) + '/clauses',
      { params: this.pageParams() },
    );
  }

  createClause(versionId: string, input: Record<string, unknown>): Observable<unknown> {
    return this.http.post(this.root + '/instruments/' + encodeURIComponent(versionId) + '/clauses', input);
  }

  listApplicabilityProfiles(): Observable<RegulatoryPage<RegulatoryApplicabilityProfile>> {
    return this.http.get<RegulatoryPage<RegulatoryApplicabilityProfile>>(this.root + '/applicability-profiles', { params: this.pageParams() });
  }

  createApplicabilityProfile(input: Record<string, unknown>): Observable<unknown> {
    return this.http.post(this.root + '/applicability-profiles', input);
  }

  listChangeProposals(): Observable<RegulatoryPage<RegulatoryChangeProposal>> {
    return this.http.get<RegulatoryPage<RegulatoryChangeProposal>>(this.root + '/change-proposals', { params: this.pageParams() });
  }

  createChangeProposal(input: Record<string, unknown>): Observable<unknown> {
    return this.http.post(this.root + '/change-proposals', input);
  }

  submitChangeProposal(id: string, reason: string): Observable<unknown> {
    return this.http.post(this.root + '/change-proposals/' + encodeURIComponent(id) + '/submit', { reason });
  }

  reviewChangeProposal(id: string, input: Record<string, unknown>): Observable<unknown> {
    return this.http.post(this.root + '/change-proposals/' + encodeURIComponent(id) + '/review', input);
  }

  approveChangeProposal(id: string, input: { approval_reference: string; reason: string }): Observable<unknown> {
    return this.http.post(this.root + '/change-proposals/' + encodeURIComponent(id) + '/approve', input);
  }

  listObligations(): Observable<RegulatoryPage<RegulatoryObligation>> {
    return this.http.get<RegulatoryPage<RegulatoryObligation>>(this.root + '/obligations', { params: this.pageParams() });
  }

  createObligation(input: Record<string, unknown>): Observable<unknown> {
    return this.http.post(this.root + '/obligations', input);
  }

  recordObligationOccurrence(id: string, input: Record<string, unknown>): Observable<unknown> {
    return this.http.post(this.root + '/obligations/' + encodeURIComponent(id) + '/occurrences', input);
  }
}

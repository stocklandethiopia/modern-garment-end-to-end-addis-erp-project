import { CommonModule } from '@angular/common';
import { Component, effect, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { forkJoin, Observable } from 'rxjs';
import { AuthSessionService } from '../../core/auth/auth-session.service';
import { EthiopianDateInputComponent } from '../../core/localization/ethiopian-date-input.component';
import { EthiopiaLocaleService } from '../../core/localization/ethiopia-locale.service';
import { AuthorityCatalogue, LegalSourceDiscoveryCatalogue, RegulatoryApplicabilityProfile, RegulatoryAuthority, RegulatoryChangeProposal, RegulatoryClause, RegulatoryInstrument, RegulatoryInstrumentVersion, RegulatoryObligation, RegulatorySourceMonitorSnapshot, RegulatoryWorkbenchService, UploadedStatutorySource } from './regulatory-workbench.service';

type Tab = 'authorities' | 'instruments' | 'applicability' | 'proposals' | 'obligations';

@Component({
  selector: 'app-regulatory-workbench',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, EthiopianDateInputComponent],
  templateUrl: './regulatory-workbench.component.html',
  styleUrl: './regulatory-workbench.component.css',
})
export class RegulatoryWorkbenchComponent {
  private readonly api = inject(RegulatoryWorkbenchService);
  private readonly fb = inject(FormBuilder);
  readonly session = inject(AuthSessionService);
  private readonly locale = inject(EthiopiaLocaleService);
  readonly tab = signal<Tab>('authorities');
  readonly authorities = signal<RegulatoryAuthority[]>([]);
  readonly authorityCatalogue = signal<AuthorityCatalogue | null>(null);
  readonly selectedAuthorityCodes = signal<string[]>([]);
  readonly authorityCatalogueReason = signal('');
  readonly authorityCatalogueImporting = signal(false);
  readonly legalSourceCatalogue = signal<LegalSourceDiscoveryCatalogue | null>(null);
  readonly selectedLegalSourceCodes = signal<string[]>([]);
  readonly legalSourceImportReason = signal('');
  readonly legalSourceImporting = signal(false);
  readonly instruments = signal<RegulatoryInstrument[]>([]);
  readonly versions = signal<RegulatoryInstrumentVersion[]>([]);
  readonly clauses = signal<RegulatoryClause[]>([]);
  readonly applicability = signal<RegulatoryApplicabilityProfile[]>([]);
  readonly proposals = signal<RegulatoryChangeProposal[]>([]);
  readonly obligations = signal<RegulatoryObligation[]>([]);
  readonly sourceMonitor = signal<RegulatorySourceMonitorSnapshot | null>(null);
  readonly sourceMonitorLoading = signal(false);
  readonly sourceMonitorIntervalHours = signal(24);
  readonly sourceMonitorReason = signal('');
  readonly selectedInstrument = signal<RegulatoryInstrument | null>(null);
  readonly selectedVersion = signal<RegulatoryInstrumentVersion | null>(null);
  readonly selectedProposal = signal<RegulatoryChangeProposal | null>(null);
  readonly loading = signal(false);
  readonly saving = signal(false);
  readonly errorMessage = signal('');
  readonly successMessage = signal('');
  readonly instrumentSourceUploading = signal(false);
  readonly versionSourceUploading = signal(false);
  readonly instrumentSourceUpload = signal<UploadedStatutorySource | null>(null);
  readonly versionSourceUpload = signal<UploadedStatutorySource | null>(null);
  private sequence = 0;
  private instrumentSourceUploadSequence = 0;
  private versionSourceUploadSequence = 0;
  private authorityCatalogueImportSequence = 0;
  private legalSourceImportSequence = 0;

  readonly authorityLevels = ['FEDERAL','REGIONAL','CITY','MUNICIPAL','PROFESSIONAL','STANDARD_BODY','OTHER'];
  readonly instrumentTypes = ['PROCLAMATION','REGULATION','DIRECTIVE','CIRCULAR','NOTICE','GAZETTE','RULING','FORM','GUIDANCE','STANDARD','PERMIT','OTHER'];
  readonly proposalTypes = ['NEW_RULE','AMENDMENT','REPEAL','INTERPRETATION','SUSPENSION'];
  readonly ruleDomains = ['INCOME_TAX','VAT','WITHHOLDING','PENSION','CUSTOMS','FOREIGN_EXCHANGE','LABOUR','OTHER'];
  readonly determinations = ['APPLIES','NOT_APPLICABLE','REVIEW_REQUIRED','CONFLICT'];
  readonly reviewDecisions = ['ACCEPT','REJECT','REQUEST_CHANGES','DEFER'];
  readonly frequencies = ['ONE_TIME','DAILY','WEEKLY','MONTHLY','QUARTERLY','ANNUAL','EVENT_BASED'];

  readonly authorityForm = this.fb.nonNullable.group({
    authority_code:['',Validators.required], authority_name:['',Validators.required], authority_level:['FEDERAL',Validators.required],
    jurisdiction_code:['ET',Validators.required], official_website_url:[''], official_domains_text:['',Validators.required],
    sector_codes_text:[''], source_hierarchy_level:[1,[Validators.required,Validators.min(1),Validators.max(6)]],
    reason:['',[Validators.required,Validators.minLength(10)]],
  });
  readonly instrumentForm = this.fb.nonNullable.group({
    authority_id:['',Validators.required], instrument_code:['',Validators.required], instrument_type:['PROCLAMATION',Validators.required],
    instrument_number:['',Validators.required], title:['',Validators.required], native_language_code:[''],
    jurisdiction_code:['ET',Validators.required], issued_on:[''], published_on:[''], source_document_reference:['',Validators.required],
    source_sha256:['',[Validators.required,Validators.pattern(/^[a-fA-F0-9]{64}$/)]], source_url:[''],
    source_observed_at:['',Validators.required], effective_from:['',Validators.required], effective_to:[''],
    source_language_code:['en',Validators.required], version_note:['',[Validators.required,Validators.minLength(10)]],
    reason:['',[Validators.required,Validators.minLength(10)]],
  });
  readonly versionForm = this.fb.nonNullable.group({
    source_document_reference:['',Validators.required], source_sha256:['',[Validators.required,Validators.pattern(/^[a-fA-F0-9]{64}$/)]],
    source_url:[''], source_observed_at:['',Validators.required], publication_date:[''], effective_from:['',Validators.required],
    effective_to:[''], source_language_code:['en',Validators.required], version_note:['',[Validators.required,Validators.minLength(10)]],
    reason:['',[Validators.required,Validators.minLength(10)]],
  });
  readonly verifyForm = this.fb.nonNullable.group({
    decision:['VERIFIED',Validators.required], official_source_confirmed:[false], checksum_confirmed:[false],
    metadata_complete:[false], qualification_code:['',Validators.required], qualification_reference:['',[Validators.required,Validators.minLength(5)]],
    reason:['',[Validators.required,Validators.minLength(10)]],
  });
  readonly clauseForm = this.fb.nonNullable.group({
    clause_reference:['',Validators.required], clause_heading:[''], source_page:[null as number | null], paragraph_locator:[''],
    excerpt_text:['',Validators.required], excerpt_sha256:[''], language_code:['en',Validators.required],
    reason:['',[Validators.required,Validators.minLength(10)]],
  });
  readonly applicabilityForm = this.fb.nonNullable.group({
    profile_code:['',Validators.required], revision_number:[1,[Validators.required,Validators.min(1)]],
    instrument_version_id:['',Validators.required], clause_id:[''], legal_entity_id:[''], business_site_id:[''],
    activity_code:[''], transaction_type:[''], taxpayer_category:[''], worker_category:[''], product_category:[''],
    jurisdiction_code:['ET',Validators.required], region_code:[''], city_code:[''], determination:['REVIEW_REQUIRED',Validators.required],
    factual_basis_json:['{}',Validators.required], basis_summary:['',[Validators.required,Validators.minLength(10)]],
    effective_from:['',Validators.required], effective_to:[''],
  });
  readonly proposalForm = this.fb.nonNullable.group({
    proposal_code:['',Validators.required], proposal_type:['NEW_RULE',Validators.required], title:['',Validators.required],
    rationale:['',[Validators.required,Validators.minLength(10)]], instrument_version_id:['',Validators.required],
    clause_id:['',Validators.required], applicability_profile_id:['',Validators.required], rule_domain:['OTHER',Validators.required],
    rule_code:['',Validators.required], proposed_rule_payload_json:['{}',Validators.required],
    effective_from:['',Validators.required], effective_to:[''], impact_summary:['',[Validators.required,Validators.minLength(10)]],
    test_vectors_json:['[]',Validators.required], impacts_json:['[]',Validators.required],
  });
  readonly submitForm = this.fb.nonNullable.group({reason:['',[Validators.required,Validators.minLength(10)]]});
  readonly reviewForm = this.fb.nonNullable.group({
    decision:['REQUEST_CHANGES',Validators.required], qualification_code:['',Validators.required],
    qualification_reference:['',[Validators.required,Validators.minLength(5)]], source_text_verified:[false],
    applicability_verified:[false], impact_mapping_reviewed:[false], test_vectors_reviewed:[false],
    decision_reason:['',[Validators.required,Validators.minLength(10)]],
  });
  readonly approvalForm = this.fb.nonNullable.group({
    approval_reference:['',[Validators.required,Validators.minLength(5)]], reason:['',[Validators.required,Validators.minLength(10)]],
  });
  readonly obligationForm = this.fb.nonNullable.group({
    obligation_code:['',Validators.required], title:['',Validators.required], description:['',[Validators.required,Validators.minLength(10)]],
    instrument_version_id:['',Validators.required], clause_id:['',Validators.required], applicability_profile_id:['',Validators.required],
    responsible_role_code:['',Validators.required], responsible_user_id:[''], frequency_code:['ANNUAL',Validators.required],
    due_rule_json:['{}',Validators.required], effective_from:['',Validators.required], effective_to:[''],
    reason:['',[Validators.required,Validators.minLength(10)]],
  });
  readonly occurrenceForm = this.fb.nonNullable.group({
    period_key:['',Validators.required], due_date:['',Validators.required], status:['SUBMITTED',Validators.required],
    evidence_document_reference:[''], submission_reference:[''], waiver_reason:[''], reason:['',[Validators.required,Validators.minLength(10)]],
  });

  constructor() {
    effect(() => {
      const tenantId = this.session.activeTenant()?.id;
      const seq = ++this.sequence;
      this.instrumentSourceUploadSequence += 1;
      this.versionSourceUploadSequence += 1;
      this.authorityCatalogueImportSequence += 1;
      this.legalSourceImportSequence += 1;
      this.legalSourceImporting.set(false);
      this.selectedLegalSourceCodes.set([]);
      this.legalSourceImportReason.set('');
      this.authorityCatalogueImporting.set(false);
      this.selectedAuthorityCodes.set([]);
      this.authorityCatalogueReason.set('');
      if (!tenantId) { this.clearState(); return; }
      this.instrumentSourceUpload.set(null);
      this.versionSourceUpload.set(null);
      this.instrumentSourceUploading.set(false);
      this.versionSourceUploading.set(false);
      this.instrumentForm.patchValue({source_document_reference: '', source_sha256: ''});
      this.versionForm.patchValue({source_document_reference: '', source_sha256: ''});
      this.loadAll(seq);
    });
  }

  private loadAll(seq: number): void {
    this.loading.set(true);
    forkJoin({
      authorities:this.api.listAuthorities(), instruments:this.api.listInstruments(),
      authorityCatalogue:this.api.listAuthorityCatalogue(), legalSourceCatalogue:this.api.listLegalSourceCatalogue(),
      applicability:this.api.listApplicabilityProfiles(), proposals:this.api.listChangeProposals(),
      obligations:this.api.listObligations(),
    }).subscribe({
      next: r => {
        if (seq !== this.sequence) return;
        this.authorities.set(r.authorities.data); this.instruments.set(r.instruments.data);
        this.authorityCatalogue.set(r.authorityCatalogue.data); this.legalSourceCatalogue.set(r.legalSourceCatalogue.data);
        this.applicability.set(r.applicability.data); this.proposals.set(r.proposals.data);
        this.obligations.set(r.obligations.data); this.loading.set(false);
      },
      error: e => {
        if (seq !== this.sequence) return;
        this.errorMessage.set(e.status === 403 ? 'Your tenant role does not include all registry read capabilities.' : e.error?.message ?? 'The registry could not be loaded.');
        this.loading.set(false);
      },
    });
  }

  reload(): void {
    if (!this.session.activeTenant()?.id) { this.clearState(); return; }
    this.loadAll(++this.sequence);
  }

  private clearState(): void {
    this.instrumentSourceUploadSequence += 1;
    this.versionSourceUploadSequence += 1;
    this.authorityCatalogueImportSequence += 1;
    this.legalSourceImportSequence += 1;
    this.authorities.set([]); this.authorityCatalogue.set(null); this.legalSourceCatalogue.set(null);
    this.selectedLegalSourceCodes.set([]); this.legalSourceImportReason.set(''); this.legalSourceImporting.set(false);
    this.selectedAuthorityCodes.set([]); this.authorityCatalogueReason.set('');
    this.authorityCatalogueImporting.set(false);
    this.instruments.set([]); this.versions.set([]); this.clauses.set([]);
    this.applicability.set([]); this.proposals.set([]); this.obligations.set([]);
    this.selectedInstrument.set(null); this.selectedVersion.set(null); this.selectedProposal.set(null);
    this.sourceMonitor.set(null); this.sourceMonitorLoading.set(false); this.sourceMonitorReason.set('');
    this.loading.set(false);
    this.instrumentSourceUploading.set(false); this.versionSourceUploading.set(false);
    this.instrumentSourceUpload.set(null); this.versionSourceUpload.set(null);
  }

  private valid(form: {invalid:boolean;markAllAsTouched:()=>void}): boolean {
    if (!form.invalid) return true;
    form.markAllAsTouched();
    return false;
  }

  private parseJson(text: string, label: string, array: boolean): object | unknown[] {
    let value: unknown;
    try { value = JSON.parse(text); } catch { throw new Error(label + ' must be valid JSON.'); }
    if (array && (!Array.isArray(value) || value.length === 0)) throw new Error(label + ' must be a non-empty JSON array.');
    if (!array && (value === null || Array.isArray(value) || typeof value !== 'object' || Object.keys(value).length === 0)) {
      throw new Error(label + ' must be a non-empty JSON object.');
    }
    return value as object | unknown[];
  }

  private command(work:()=>Observable<unknown>, message:string): void {
    this.saving.set(true); this.errorMessage.set(''); this.successMessage.set('');
    work().subscribe({
      next:()=>{this.saving.set(false);this.successMessage.set(message);this.reload();},
      error:e=>{this.saving.set(false);this.errorMessage.set(e.status===403?'The server denied the command because the actor lacks its tenant domain capability.':e.error?.message??'The command was rejected. Review the evidence and current record state.');},
    });
  }

  setTab(tab:Tab):void{this.tab.set(tab);this.errorMessage.set('');this.successMessage.set('');}
  formatCode(value:string|null|undefined):string{return value?value.replaceAll('_',' '):'Not recorded';}

  displayCalendarDate(value:string|null|undefined):string{
    if(!value)return 'Not recorded';
    try{return this.locale.formatDateBothCalendars(value);}catch{return 'Unparsed date: '+value;}
  }
  displayDateRange(start:string,end:string|null|undefined):string{
    return this.displayCalendarDate(start)+' → '+(end?this.displayCalendarDate(end):'Open-ended');
  }
  displayTimestamp(value:string|null|undefined):string{
    if(!value)return 'Not recorded';
    try{return this.locale.formatTimestamp(value);}catch{return 'Unparsed timestamp: '+value;}
  }
  displayTimeZone():string{return this.locale.profile.timeZone;}
  private tenantDateTimeToUtc(value:string):string|null{
    try{return this.locale.tenantLocalDateTimeToUtc(value);}
    catch(error){this.errorMessage.set(error instanceof Error?error.message:'The tenant-local time could not be converted to UTC.');return null;}
  }
  uploadInstrumentSource(event: Event): void { this.uploadSourceFile(event, 'instrument'); }
  uploadVersionSource(event: Event): void { this.uploadSourceFile(event, 'version'); }

  private uploadSourceFile(event: Event, target: 'instrument' | 'version'): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;

    if (file.size > 100 * 1024 * 1024) {
      this.errorMessage.set('Source files must not exceed 100 MB.');
      input.value = '';
      return;
    }

    const tenantId = this.session.activeTenant()?.id;
    if (!tenantId) { input.value = ''; return; }

    const isInstrument = target === 'instrument';
    const expectedInstrumentId = isInstrument ? null : this.selectedInstrument()?.id ?? null;
    if (!isInstrument && !expectedInstrumentId) {
      input.value = '';
      this.errorMessage.set('Select an instrument before uploading a new source version.');
      return;
    }

    const requestSequence = isInstrument
      ? ++this.instrumentSourceUploadSequence
      : ++this.versionSourceUploadSequence;
    const progress = isInstrument ? this.instrumentSourceUploading : this.versionSourceUploading;
    const sourceState = isInstrument ? this.instrumentSourceUpload : this.versionSourceUpload;
    const form = isInstrument ? this.instrumentForm : this.versionForm;
    const isCurrentRequest = (): boolean => {
      const sequenceIsCurrent = isInstrument
        ? requestSequence === this.instrumentSourceUploadSequence
        : requestSequence === this.versionSourceUploadSequence;

      return sequenceIsCurrent
        && this.session.activeTenant()?.id === tenantId
        && (isInstrument || this.selectedInstrument()?.id === expectedInstrumentId);
    };

    // Clear the browser input immediately; the File object remains valid for the request.
    input.value = '';
    sourceState.set(null);
    form.patchValue({ source_document_reference: '', source_sha256: '' });
    progress.set(true);
    this.errorMessage.set('');
    this.successMessage.set('');

    this.api.uploadStatutorySource(file).subscribe({
      next: (response) => {
        if (!isCurrentRequest()) return;
        form.patchValue({
          source_document_reference: response.data.id,
          source_sha256: response.data.sha256,
        });
        sourceState.set(response.data);
        progress.set(false);
        this.successMessage.set('Source bytes are stored in tenant-private storage. The server generated this SHA-256; source verification is still a separate review step.');
      },
      error: (error) => {
        if (!isCurrentRequest()) return;
        progress.set(false);
        this.errorMessage.set(error.status === 403
          ? 'The server denied source upload because the actor lacks the regulatory registration capability.'
          : error.error?.message ?? 'The private source upload failed. No source version has been registered.');
        input.value = '';
      },
    });
  }

  displayDomains(value:string[]|string):string{return Array.isArray(value)?value.join(', '):value;}
  setAuthorityCatalogueReason(event: Event): void {
    this.authorityCatalogueReason.set((event.target as HTMLTextAreaElement).value);
  }

  toggleAuthorityCatalogueSelection(authorityCode: string, event: Event): void {
    const checked = (event.target as HTMLInputElement).checked;
    this.selectedAuthorityCodes.update((selected) => checked
      ? [...new Set([...selected, authorityCode])]
      : selected.filter((code) => code !== authorityCode));
  }

  importSelectedAuthorityEntries(): void {
    const catalogue = this.authorityCatalogue();
    const tenantId = this.session.activeTenant()?.id;
    const authorityCodes = this.selectedAuthorityCodes();
    const reason = this.authorityCatalogueReason().trim();

    if (!tenantId || !catalogue) {
      this.errorMessage.set('Select an active tenant and load the authority catalogue before importing.');
      return;
    }
    if (authorityCodes.length === 0) {
      this.errorMessage.set('Select at least one authority entry to import.');
      return;
    }
    if (reason.length < 10 || reason.length > 1000) {
      this.errorMessage.set('Enter an import reason between 10 and 1000 characters.');
      return;
    }

    const requestSequence = ++this.authorityCatalogueImportSequence;
    this.authorityCatalogueImporting.set(true);
    this.errorMessage.set('');
    this.successMessage.set('');
    this.api.importAuthorityCatalogue({
      catalogue_version: catalogue.catalogue_version,
      authority_codes: authorityCodes,
      reason,
    }).subscribe({
      next: (response) => {
        if (requestSequence !== this.authorityCatalogueImportSequence
          || this.session.activeTenant()?.id !== tenantId) return;
        this.authorityCatalogueImporting.set(false);
        this.selectedAuthorityCodes.set([]);
        this.authorityCatalogueReason.set('');
        this.successMessage.set(
          response.data.imported_count+' authority entr'+(response.data.imported_count === 1 ? 'y' : 'ies')
          +' imported; '+response.data.already_imported_count+' already present. No legal instrument or statutory rule was activated.',
        );
        this.reload();
      },
      error: (error) => {
        if (requestSequence !== this.authorityCatalogueImportSequence
          || this.session.activeTenant()?.id !== tenantId) return;
        this.authorityCatalogueImporting.set(false);
        this.errorMessage.set(error.status === 403
          ? 'The server denied catalogue import because the actor lacks the tenant authority-management capability.'
          : error.error?.message ?? 'The selected authority entries were not imported.');
      },
    });
  }



  setLegalSourceImportReason(event: Event): void {
    this.legalSourceImportReason.set((event.target as HTMLTextAreaElement).value);
  }

  toggleLegalSourceSelection(sourceCode: string, event: Event): void {
    const checked = (event.target as HTMLInputElement).checked;
    this.selectedLegalSourceCodes.update((selected) => checked
      ? [...new Set([...selected, sourceCode])]
      : selected.filter((code) => code !== sourceCode));
  }

  importSelectedLegalSources(): void {
    const catalogue = this.legalSourceCatalogue();
    const tenantId = this.session.activeTenant()?.id;
    const sourceCodes = this.selectedLegalSourceCodes();
    const reason = this.legalSourceImportReason().trim();

    if (!tenantId || !catalogue) {
      this.errorMessage.set('Select an active tenant and load the legal-source discovery catalogue before importing.');
      return;
    }
    if (sourceCodes.length === 0) {
      this.errorMessage.set('Select at least one legal-source discovery entry to import.');
      return;
    }
    if (reason.length < 10 || reason.length > 1000) {
      this.errorMessage.set('Enter a legal-source discovery import reason between 10 and 1000 characters.');
      return;
    }

    const requestSequence = ++this.legalSourceImportSequence;
    this.legalSourceImporting.set(true);
    this.errorMessage.set('');
    this.successMessage.set('');
    this.api.importLegalSourceCatalogue({
      catalogue_version: catalogue.catalogue_version,
      source_codes: sourceCodes,
      reason,
    }).subscribe({
      next: (response) => {
        if (requestSequence !== this.legalSourceImportSequence
          || this.session.activeTenant()?.id !== tenantId) return;
        this.legalSourceImporting.set(false);
        this.selectedLegalSourceCodes.set([]);
        this.legalSourceImportReason.set('');
        this.successMessage.set(
          response.data.imported_count+' legal-source discovery entr'+(response.data.imported_count === 1 ? 'y' : 'ies')
          +' imported; '+response.data.already_imported_count+' already present. No source was verified and no legal instrument or statutory rule was created or activated.',
        );
        this.reload();
      },
      error: (error) => {
        if (requestSequence !== this.legalSourceImportSequence
          || this.session.activeTenant()?.id !== tenantId) return;
        this.legalSourceImporting.set(false);
        this.errorMessage.set(error.status === 403
          ? 'The server denied legal-source discovery import because the actor lacks the tenant authority-management capability.'
          : error.error?.message ?? 'The selected legal-source discovery entries were not imported.');
      },
    });
  }

  createAuthority():void{
    if(!this.valid(this.authorityForm))return;const v=this.authorityForm.getRawValue();
    this.command(()=>this.api.createAuthority({
      authority_code:v.authority_code.trim(),authority_name:v.authority_name.trim(),authority_level:v.authority_level,
      jurisdiction_code:v.jurisdiction_code.trim(),official_website_url:v.official_website_url.trim()||null,
      official_domains:v.official_domains_text.split(',').map(x=>x.trim().toLowerCase()).filter(Boolean),
      sector_codes:v.sector_codes_text.split(',').map(x=>x.trim()).filter(Boolean),source_hierarchy_level:v.source_hierarchy_level,reason:v.reason.trim(),
    }),'Authority registration appended.');
  }

  createInstrument():void{
    if(!this.valid(this.instrumentForm))return;
    const v=this.instrumentForm.getRawValue();
    const uploaded=this.instrumentSourceUpload();
    if(!uploaded||uploaded.id!==v.source_document_reference||uploaded.sha256!==v.source_sha256){
      this.errorMessage.set('Upload the authoritative source file here before registering the instrument.');
      return;
    }
    const sourceObservedAt=this.tenantDateTimeToUtc(v.source_observed_at);
    if(!sourceObservedAt)return;
    this.command(()=>this.api.createInstrument({
      authority_id:v.authority_id,instrument_code:v.instrument_code.trim(),instrument_type:v.instrument_type,
      instrument_number:v.instrument_number.trim(),title:v.title.trim(),native_language_code:v.native_language_code.trim()||null,
      jurisdiction_code:v.jurisdiction_code.trim(),issued_on:v.issued_on||null,published_on:v.published_on||null,
      source_document_reference:v.source_document_reference.trim(),source_sha256:v.source_sha256.trim().toLowerCase(),
      source_url:v.source_url.trim()||null,source_observed_at:sourceObservedAt,effective_from:v.effective_from,
      effective_to:v.effective_to||null,source_language_code:v.source_language_code,version_note:v.version_note.trim(),reason:v.reason.trim(),
    }),'Instrument and first immutable source version captured.');
  }

  selectInstrument(i:RegulatoryInstrument):void{
    this.versionSourceUploadSequence += 1;
    this.versionSourceUpload.set(null);
    this.versionSourceUploading.set(false);
    this.versionForm.patchValue({source_document_reference:'',source_sha256:''});
    this.selectedInstrument.set(i);this.selectedVersion.set(null);this.clauses.set([]);this.sourceMonitor.set(null);
    this.api.listInstrumentVersions(i.id).subscribe({next:r=>this.versions.set(r.data),error:e=>this.errorMessage.set(e.error?.message??'Versions could not be loaded.')});
  }
  closeInstrument():void{this.versionSourceUploadSequence += 1;this.versionSourceUpload.set(null);this.versionSourceUploading.set(false);this.selectedInstrument.set(null);this.selectedVersion.set(null);this.versions.set([]);this.clauses.set([]);this.sourceMonitor.set(null);this.sourceMonitorReason.set('');}
  selectVersion(v:RegulatoryInstrumentVersion):void{
    this.selectedVersion.set(v);this.loadSourceMonitor(v);this.api.listClauses(v.id).subscribe({next:r=>this.clauses.set(r.data),error:e=>this.errorMessage.set(e.error?.message??'Clauses could not be loaded.')});
    this.applicabilityForm.patchValue({instrument_version_id:v.id});this.proposalForm.patchValue({instrument_version_id:v.id});
  }

  private loadSourceMonitor(version: RegulatoryInstrumentVersion): void {
    const instrument = this.selectedInstrument();
    if (!instrument) return;
    this.sourceMonitorLoading.set(true);
    this.api.getSourceMonitor(instrument.id, version.id).subscribe({
      next: response => {
        if (this.selectedInstrument()?.id !== instrument.id || this.selectedVersion()?.id !== version.id) return;
        this.sourceMonitor.set(response.data);
        this.sourceMonitorLoading.set(false);
      },
      error: error => {
        if (this.selectedInstrument()?.id !== instrument.id || this.selectedVersion()?.id !== version.id) return;
        this.sourceMonitorLoading.set(false);
        this.errorMessage.set(error.error?.message ?? 'Official-source monitoring state could not be loaded.');
      },
    });
  }

  setSourceMonitorInterval(event: Event): void {
    const value = Number((event.target as HTMLInputElement).value);
    this.sourceMonitorIntervalHours.set(Number.isInteger(value) ? Math.max(1, Math.min(720, value)) : 24);
  }

  setSourceMonitorReason(event: Event): void {
    this.sourceMonitorReason.set((event.target as HTMLTextAreaElement).value);
  }

  configureSourceMonitoring(enabled: boolean): void {
    const instrument = this.selectedInstrument();
    const version = this.selectedVersion();
    const reason = this.sourceMonitorReason().trim();
    if (!instrument || !version) {
      this.errorMessage.set('Select an exact immutable source version before configuring monitoring.');
      return;
    }
    if (reason.length < 10 || reason.length > 1000) {
      this.errorMessage.set('Enter a monitoring reason between 10 and 1000 characters.');
      return;
    }
    this.sourceMonitorLoading.set(true);
    this.api.configureSourceMonitor(instrument.id, version.id, {
      enabled,
      interval_hours: this.sourceMonitorIntervalHours(),
      reason,
    }).subscribe({
      next: response => {
        if (this.selectedInstrument()?.id !== instrument.id || this.selectedVersion()?.id !== version.id) return;
        this.sourceMonitor.set(response.data);
        this.sourceMonitorLoading.set(false);
        this.sourceMonitorReason.set('');
        this.successMessage.set(enabled
          ? 'Official-source monitoring enabled for this immutable version. A changed fingerprint will be held for review only.'
          : 'Official-source monitoring paused for this version.');
      },
      error: error => {
        if (this.selectedInstrument()?.id !== instrument.id || this.selectedVersion()?.id !== version.id) return;
        this.sourceMonitorLoading.set(false);
        this.errorMessage.set(error.status === 403
          ? 'The actor lacks the tenant capability to manage official-source monitoring.'
          : error.error?.message ?? 'Official-source monitoring could not be configured.');
      },
    });
  }

  addVersion():void{
    const i=this.selectedInstrument();
    if(!i||!this.valid(this.versionForm))return;
    const v=this.versionForm.getRawValue();
    const uploaded=this.versionSourceUpload();
    if(!uploaded||uploaded.id!==v.source_document_reference||uploaded.sha256!==v.source_sha256){
      this.errorMessage.set('Upload the new source-version bytes before appending this version.');
      return;
    }
    const sourceObservedAt=this.tenantDateTimeToUtc(v.source_observed_at);
    if(!sourceObservedAt)return;
    this.command(()=>this.api.addInstrumentVersion(i.id,{
      source_document_reference:v.source_document_reference.trim(),source_sha256:v.source_sha256.trim().toLowerCase(),
      source_url:v.source_url.trim()||null,source_observed_at:sourceObservedAt,publication_date:v.publication_date||null,
      effective_from:v.effective_from,effective_to:v.effective_to||null,source_language_code:v.source_language_code,
      version_note:v.version_note.trim(),reason:v.reason.trim(),
    }),'New immutable instrument version appended.');
  }

  verifySource():void{
    const vrs=this.selectedVersion();if(!vrs||!this.valid(this.verifyForm))return;const v=this.verifyForm.getRawValue();
    this.command(()=>this.api.verifySource(vrs.id,{...v,qualification_reference:v.qualification_reference.trim(),reason:v.reason.trim()}),'Source verification decision appended.');
  }
  createClause():void{
    const vrs=this.selectedVersion();if(!vrs||!this.valid(this.clauseForm))return;const v=this.clauseForm.getRawValue();
    this.command(()=>this.api.createClause(vrs.id,{
      clause_reference:v.clause_reference.trim(),clause_heading:v.clause_heading.trim()||null,source_page:v.source_page||null,
      paragraph_locator:v.paragraph_locator.trim()||null,excerpt_text:v.excerpt_text,excerpt_sha256:v.excerpt_sha256.trim()||null,
      language_code:v.language_code,reason:v.reason.trim(),
    }),'Clause locator appended.');
  }

  createApplicability():void{
    if(!this.valid(this.applicabilityForm))return;
    try{const v=this.applicabilityForm.getRawValue();const factual=this.parseJson(v.factual_basis_json,'Factual basis',false);
      this.command(()=>this.api.createApplicabilityProfile({
        profile_code:v.profile_code.trim(),revision_number:v.revision_number,instrument_version_id:v.instrument_version_id,
        clause_id:v.clause_id.trim()||null,legal_entity_id:v.legal_entity_id.trim()||null,business_site_id:v.business_site_id.trim()||null,
        activity_code:v.activity_code.trim()||null,transaction_type:v.transaction_type.trim()||null,taxpayer_category:v.taxpayer_category.trim()||null,
        worker_category:v.worker_category.trim()||null,product_category:v.product_category.trim()||null,jurisdiction_code:v.jurisdiction_code.trim(),
        region_code:v.region_code.trim()||null,city_code:v.city_code.trim()||null,determination:v.determination,factual_basis:factual,
        basis_summary:v.basis_summary.trim(),effective_from:v.effective_from,effective_to:v.effective_to||null,
      }),'Applicability decision recorded.');
    }catch(e){this.errorMessage.set(e instanceof Error?e.message:'Factual-basis JSON is invalid.');}
  }

  createProposal():void{
    if(!this.valid(this.proposalForm))return;
    try{const v=this.proposalForm.getRawValue();const payload=this.parseJson(v.proposed_rule_payload_json,'Rule payload',false);
      const vectors=this.parseJson(v.test_vectors_json,'Test vectors',true);const impacts=this.parseJson(v.impacts_json,'Impacts',true);
      this.command(()=>this.api.createChangeProposal({
        proposal_code:v.proposal_code.trim(),proposal_type:v.proposal_type,title:v.title.trim(),rationale:v.rationale.trim(),
        instrument_version_id:v.instrument_version_id,clause_id:v.clause_id.trim(),applicability_profile_id:v.applicability_profile_id,
        rule_domain:v.rule_domain,rule_code:v.rule_code.trim(),proposed_rule_payload:payload,effective_from:v.effective_from,
        effective_to:v.effective_to||null,impact_summary:v.impact_summary.trim(),test_vectors:vectors,impacts,
      }),'Change proposal saved as DRAFT; no rule is activated.');
    }catch(e){this.errorMessage.set(e instanceof Error?e.message:'Proposal JSON is invalid.');}
  }
  selectProposal(p:RegulatoryChangeProposal):void{this.selectedProposal.set(p);}
  submitProposal(p:RegulatoryChangeProposal):void{
    if(!this.valid(this.submitForm))return;this.command(()=>this.api.submitChangeProposal(p.id,this.submitForm.getRawValue().reason.trim()),'Proposal submitted for independent review.');
  }
  reviewProposal(p:RegulatoryChangeProposal):void{
    if(!this.valid(this.reviewForm))return;const v=this.reviewForm.getRawValue();
    this.command(()=>this.api.reviewChangeProposal(p.id,{...v,qualification_reference:v.qualification_reference.trim(),decision_reason:v.decision_reason.trim()}),'Professional review decision appended.');
  }
  approveProposal(p:RegulatoryChangeProposal):void{
    if(!this.valid(this.approvalForm))return;const v=this.approvalForm.getRawValue();
    this.command(()=>this.api.approveChangeProposal(p.id,{approval_reference:v.approval_reference.trim(),reason:v.reason.trim()}),'Separate compliance approval appended.');
  }
  createObligation():void{
    if(!this.valid(this.obligationForm))return;
    try{const v=this.obligationForm.getRawValue();const due=this.parseJson(v.due_rule_json,'Due rule',false);
      this.command(()=>this.api.createObligation({
        obligation_code:v.obligation_code.trim(),title:v.title.trim(),description:v.description.trim(),
        instrument_version_id:v.instrument_version_id.trim(),clause_id:v.clause_id.trim(),applicability_profile_id:v.applicability_profile_id.trim(),
        responsible_role_code:v.responsible_role_code.trim(),responsible_user_id:v.responsible_user_id.trim()||null,
        frequency_code:v.frequency_code,due_rule:due,effective_from:v.effective_from,effective_to:v.effective_to||null,reason:v.reason.trim(),
      }),'Compliance obligation registered.');
    }catch(e){this.errorMessage.set(e instanceof Error?e.message:'Due rule JSON is invalid.');}
  }
  recordOccurrence(o:RegulatoryObligation):void{
    if(!this.valid(this.occurrenceForm))return;const v=this.occurrenceForm.getRawValue();
    this.command(()=>this.api.recordObligationOccurrence(o.id,{
      ...v,evidence_document_reference:v.evidence_document_reference.trim()||null,submission_reference:v.submission_reference.trim()||null,
      waiver_reason:v.waiver_reason.trim()||null,reason:v.reason.trim(),
    }),'Obligation occurrence evidence appended.');
  }
}

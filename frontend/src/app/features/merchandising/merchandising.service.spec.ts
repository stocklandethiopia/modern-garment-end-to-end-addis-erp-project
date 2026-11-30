import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting, HttpTestingController } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';

import { MerchandisingService } from './merchandising.service';

describe('MerchandisingService', () => {
  let service: MerchandisingService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [
        provideHttpClient(),
        provideHttpClientTesting(),
      ],
    });

    service = TestBed.inject(MerchandisingService);
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    http.verify();
  });

  it('loads initiatives from the tenant-scoped product API', () => {
    service.listInitiatives().subscribe((response) => {
      expect(response.data).toHaveLength(1);
      expect(response.data[0]?.code).toBe('SS27-URBAN-01');
    });

    const request = http.expectOne('/api/v1/product/initiatives');
    expect(request.request.method).toBe('GET');
    request.flush({
      data: [{
        id: 'initiative-1',
        code: 'SS27-URBAN-01',
        title: 'Urban everyday collection',
        status: 'DRAFT',
        current_version: 1,
      }],
      current_page: 1,
      last_page: 1,
      total: 1,
    });
  });

  it('filters captured market insights by initiative without changing the source endpoint', () => {
    service.listMarketInsights('initiative-1').subscribe((response) => {
      expect(response.data).toHaveLength(0);
    });

    const request = http.expectOne((candidate) =>
      candidate.url === '/api/v1/product/market-insights'
      && candidate.params.get('initiative_id') === 'initiative-1',
    );
    expect(request.request.method).toBe('GET');
    request.flush({ data: [], current_page: 1, last_page: 1, total: 0 });
  });

  it('submits conditional initiative evidence and posts an independent verification decision', () => {
    service.submitConditionEvidence('initiative-1', 'condition-1', {
      evidence_reference: 'document-reference://quality/report-001',
      evidence_summary: 'The report demonstrates completion of the required quality checks.',
      submission_reason: 'Submitting the evidence for independent condition review.',
    }).subscribe((response) => {
      expect(response.data.status).toBe('SUBMITTED');
    });

    const submission = http.expectOne('/api/v1/product/initiatives/initiative-1/conditions/condition-1/evidence');
    expect(submission.request.method).toBe('POST');
    expect(submission.request.body.evidence_reference).toBe('document-reference://quality/report-001');
    submission.flush({ data: { id: 'condition-1', status: 'SUBMITTED' } });

    service.decideCondition('initiative-1', 'condition-1', {
      decision: 'VERIFY',
      reason: 'The evidence satisfies the approved condition.',
    }).subscribe((response) => {
      expect(response.data.initiative.status).toBe('APPROVED');
    });

    const decision = http.expectOne('/api/v1/product/initiatives/initiative-1/conditions/condition-1/decisions');
    expect(decision.request.method).toBe('POST');
    expect(decision.request.body.decision).toBe('VERIFY');
    decision.flush({ data: { condition: { id: 'condition-1', status: 'VERIFIED' }, initiative: { id: 'initiative-1', status: 'APPROVED' } } });
  });

  it('posts source provenance independently from the market insight record', () => {
    service.createInsightSource({
      source_type: 'STORE_OBSERVATION',
      source_name: 'Addis store visit notes',
      source_reference: 'internal-research://store/visit/01',
      capture_method: 'STRUCTURED_STORE_OBSERVATION',
      geography: 'Addis Ababa',
      reliability_score: 0.85,
      permitted_use_basis: 'Internal merchandising research',
      limitations: 'Small convenience sample',
    }).subscribe((response) => {
      expect(response.data.id).toBe('source-1');
    });

    const request = http.expectOne('/api/v1/product/insight-sources');
    expect(request.request.method).toBe('POST');
    expect(request.request.body.source_reference).toBe('internal-research://store/visit/01');
    request.flush({ data: { id: 'source-1', source_name: 'Addis store visit notes' } });
  });

  it('posts a version-checked initiative revision', () => {
    service.reviseInitiative('initiative-1', {
      expected_version: 1,
      change_reason: 'A new market observation changes the proposal.',
      sponsor_entity_id: null,
      title: 'Revised collection',
      problem_statement: 'The evidence changes the original product opportunity.',
      objective: 'Validate the revised proposal.',
      target_market: 'Ethiopia',
      target_consumer: 'Urban adults',
      expected_benefit: 'Improved proposition fit',
    }).subscribe((response) => {
      expect(response.version).toBe(2);
      expect(response.data.current_version).toBe(2);
    });

    const request = http.expectOne('/api/v1/product/initiatives/initiative-1/revisions');
    expect(request.request.method).toBe('POST');
    expect(request.request.body.expected_version).toBe(1);
    request.flush({ data: { id: 'initiative-1', current_version: 2 }, version: 2 });
  });

  it('posts an independent reopening request for a parked or rejected initiative', () => {
    service.reopenInitiative('initiative-1', {
      expected_version: 2,
      reason: 'A new source-backed opportunity supports reconsideration.',
    }).subscribe((response) => {
      expect(response.version).toBe(3);
      expect(response.data.status).toBe('DRAFT');
    });

    const request = http.expectOne('/api/v1/product/initiatives/initiative-1/reopen');
    expect(request.request.method).toBe('POST');
    request.flush({ data: { id: 'initiative-1', current_version: 3, status: 'DRAFT' }, version: 3 });
  });

});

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
  it('submits an independent market insight review with an idempotency key', () => {
    service.reviewMarketInsight('insight-1', {
      decision: 'VALIDATE',
      reason: 'The evidence rights and privacy purpose were checked independently.',
      permitted_use_evidence_reference: 'internal-rights-review://case-001',
      permitted_use_confirmed: true,
      privacy_purpose_confirmed: true,
      idempotency_key: 'market-insight-review-0001',
    }).subscribe((response) => {
      expect(response.data.decision).toBe('VALIDATE');
      expect(response.deduplicated).toBe(false);
    });

    const request = http.expectOne('/api/v1/product/market-insights/insight-1/reviews');
    expect(request.request.method).toBe('POST');
    expect(request.request.body.idempotency_key).toBe('market-insight-review-0001');
    request.flush({
      data: { id: 'review-1', decision: 'VALIDATE', review_no: 1, reviewed_at: '2026-11-30T10:00:00Z' },
      deduplicated: false,
    });
  });

  });
});

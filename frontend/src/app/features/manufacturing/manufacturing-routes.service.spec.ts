import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting, HttpTestingController } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';

import { ManufacturingRoutesService } from './manufacturing-routes.service';

describe('ManufacturingRoutesService', () => {
  let service: ManufacturingRoutesService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    service = TestBed.inject(ManufacturingRoutesService);
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  it('lists route versions and retrieves ordered route detail', () => {
    service.listRoutes('APPROVED').subscribe((response) => {
      expect(response.data.data[0]?.status).toBe('APPROVED');
      expect(response.data.total).toBe(1);
    });
    const list = http.expectOne((request) => request.url === '/api/v1/manufacturing/routes'
      && request.params.get('status') === 'APPROVED');
    expect(list.request.method).toBe('GET');
    list.flush({ data: { data: [{ id: 'route-1', status: 'APPROVED' }], current_page: 1, last_page: 1, total: 1 } });

    service.getRoute('route-1').subscribe((detail) => {
      expect(detail.data.route_code).toBe('CORE-JACKET');
      expect(detail.steps[0]?.step_no).toBe(1);
    });
    const detail = http.expectOne('/api/v1/manufacturing/routes/route-1');
    expect(detail.request.method).toBe('GET');
    detail.flush({ data: { id: 'route-1', route_code: 'CORE-JACKET' }, steps: [{ step_no: 1 }] });
  });

  it('creates a route, persists ordered steps, and records submission and independent decision commands', () => {
    service.createRoute({
      style_id: 'style-1',
      style_revision_no: 2,
      version_no: 1,
      route_code: 'CORE-JACKET',
      route_reason: 'Initial approved route for the jacket construction.',
      effective_from: '2026-11-30',
      effective_to: '2027-11-30',
    }).subscribe((response) => expect(response.data.status).toBe('DRAFT'));
    const create = http.expectOne('/api/v1/manufacturing/routes');
    expect(create.request.method).toBe('POST');
    expect(create.request.body.effective_to).toBe('2027-11-30');
    create.flush({ data: { id: 'route-1', status: 'DRAFT' } });

    service.addSteps('route-1', [{
      step_code: 'CUT-001',
      department_code: 'CUTTING',
      operation_name: 'Panel cutting',
      process_type: 'CUTTING',
      is_optional: false,
      condition_expression: null,
      predecessor_step_no: null,
      subcontract_allowed: false,
      quality_gate: false,
      standard_minutes: 2.5,
      required_skill_code: 'CUTTING_OPERATOR',
      work_instruction_reference: null,
    }]).subscribe((response) => expect(response.data).toHaveLength(1));
    const steps = http.expectOne('/api/v1/manufacturing/routes/route-1/steps');
    expect(steps.request.body.steps[0].department_code).toBe('CUTTING');
    steps.flush({ data: [{ step_no: 1 }] });

    service.submitRoute('route-1').subscribe((response) => expect(response.data.status).toBe('SUBMITTED'));
    const submit = http.expectOne('/api/v1/manufacturing/routes/route-1/submit');
    submit.flush({ data: { id: 'route-1', status: 'SUBMITTED' } });

    service.decideRoute('route-1', { approve: true, reason: 'Independent process engineering review completed.' })
      .subscribe((response) => expect(response.data.status).toBe('APPROVED'));
    const decision = http.expectOne('/api/v1/manufacturing/routes/route-1/decision');
    expect(decision.request.body.approve).toBe(true);
    decision.flush({ data: { id: 'route-1', status: 'APPROVED' } });
  });
});

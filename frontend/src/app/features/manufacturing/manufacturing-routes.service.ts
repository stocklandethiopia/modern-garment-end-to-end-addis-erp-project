import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

export interface ManufacturingRoute {
  id: string;
  style_id: string;
  style_revision_no: number;
  version_no: number;
  route_code: string;
  route_reason: string;
  status: 'DRAFT' | 'SUBMITTED' | 'APPROVED' | 'REJECTED';
  effective_from: string | null;
  effective_to: string | null;
  created_by: string;
  submitted_by: string | null;
  submitted_at: string | null;
  decided_by: string | null;
  decided_at: string | null;
  decision_reason: string | null;
  created_at: string;
  updated_at: string;
  style_code?: string;
  style_name?: string;
  step_count?: number;
}

export interface ManufacturingRouteStep {
  id?: string;
  step_no?: number;
  step_code: string;
  department_code: string;
  operation_name: string;
  process_type: string;
  is_optional: boolean;
  condition_expression: Record<string, unknown> | string | null;
  predecessor_step_no: number | null;
  subcontract_allowed: boolean;
  quality_gate: boolean;
  standard_minutes: string | number | null;
  required_skill_code: string | null;
  work_instruction_reference: string | null;
}

export interface ManufacturingRoutePage {
  data: {
    data: ManufacturingRoute[];
    current_page: number;
    last_page: number;
    total: number;
  };
}

export interface ManufacturingRouteDetail {
  data: ManufacturingRoute;
  steps: ManufacturingRouteStep[];
}

export interface ManufacturingRouteInput {
  style_id: string;
  style_revision_no: number;
  version_no: number;
  route_code: string;
  route_reason: string;
  effective_from: string | null;
  effective_to: string | null;
}

export interface ManufacturingRouteDecisionInput {
  approve: boolean;
  reason: string;
}

@Injectable({ providedIn: 'root' })
export class ManufacturingRoutesService {
  private readonly http = inject(HttpClient);
  private readonly base = '/api/v1/manufacturing';

  listRoutes(status?: string): Observable<ManufacturingRoutePage> {
    let params = new HttpParams();
    if (status) params = params.set('status', status);
    return this.http.get<ManufacturingRoutePage>(this.base + '/routes', { params });
  }

  getRoute(routeId: string): Observable<ManufacturingRouteDetail> {
    return this.http.get<ManufacturingRouteDetail>(this.base + '/routes/' + encodeURIComponent(routeId));
  }

  createRoute(input: ManufacturingRouteInput): Observable<{ data: ManufacturingRoute }> {
    return this.http.post<{ data: ManufacturingRoute }>(this.base + '/routes', input);
  }

  addSteps(routeId: string, steps: ManufacturingRouteStep[]): Observable<{ data: ManufacturingRouteStep[] }> {
    return this.http.post<{ data: ManufacturingRouteStep[] }>(
      this.base + '/routes/' + encodeURIComponent(routeId) + '/steps',
      { steps },
    );
  }

  submitRoute(routeId: string): Observable<{ data: ManufacturingRoute }> {
    return this.http.post<{ data: ManufacturingRoute }>(
      this.base + '/routes/' + encodeURIComponent(routeId) + '/submit',
      {},
    );
  }

  decideRoute(routeId: string, input: ManufacturingRouteDecisionInput): Observable<{ data: ManufacturingRoute }> {
    return this.http.post<{ data: ManufacturingRoute }>(
      this.base + '/routes/' + encodeURIComponent(routeId) + '/decision',
      input,
    );
  }
}

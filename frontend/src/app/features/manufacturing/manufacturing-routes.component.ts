import { JsonPipe } from '@angular/common';
import { HttpErrorResponse } from '@angular/common/http';
import { Component, effect, inject, signal } from '@angular/core';
import { FormControl, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';

import { AuthSessionService } from '../../core/auth/auth-session.service';
import { EthiopianDateInputComponent } from '../../core/localization/ethiopian-date-input.component';
import { TenantDatePipe, TenantTimestampPipe } from '../../core/localization/tenant-format.pipes';
import { ProductDevelopmentService, StyleDetail, StyleRecord } from '../product-development/product-development.service';
import {
  ManufacturingRoute,
  ManufacturingRouteDecisionInput,
  ManufacturingRouteStep,
  ManufacturingRoutesService,
} from './manufacturing-routes.service';

@Component({
  selector: 'app-manufacturing-routes',
  standalone: true,
  imports: [EthiopianDateInputComponent, TenantDatePipe, TenantTimestampPipe, JsonPipe, ReactiveFormsModule],
  templateUrl: './manufacturing-routes.component.html',
  styleUrl: './manufacturing-routes.component.css',
})
export class ManufacturingRoutesComponent {
  private readonly api = inject(ManufacturingRoutesService);
  private readonly productApi = inject(ProductDevelopmentService);
  readonly session = inject(AuthSessionService);

  readonly styles = signal<StyleRecord[]>([]);
  readonly selectedStyle = signal<StyleDetail | null>(null);
  readonly routes = signal<ManufacturingRoute[]>([]);
  readonly selectedRoute = signal<ManufacturingRoute | null>(null);
  readonly routeSteps = signal<ManufacturingRouteStep[]>([]);
  readonly totalRoutes = signal(0);
  readonly loading = signal(false);
  readonly loadingDetail = signal(false);
  readonly saving = signal(false);
  readonly errorMessage = signal<string | null>(null);
  readonly successMessage = signal<string | null>(null);
  readonly showCreateForm = signal(false);
  readonly filterStatus = signal('');

  private tenantSequence = 0;
  private detailSequence = 0;

  readonly routeForm = new FormGroup({
    style_id: new FormControl('', { nonNullable: true, validators: [Validators.required] }),
    style_revision_no: new FormControl('', { nonNullable: true, validators: [Validators.required] }),
    version_no: new FormControl(1, { nonNullable: true, validators: [Validators.required, Validators.min(1)] }),
    route_code: new FormControl('', { nonNullable: true, validators: [Validators.required, Validators.maxLength(100)] }),
    route_reason: new FormControl('', { nonNullable: true, validators: [Validators.required, Validators.minLength(10), Validators.maxLength(2000)] }),
    effective_from: new FormControl('', { nonNullable: true }),
    effective_to: new FormControl('', { nonNullable: true }),
    steps_json: new FormControl(this.defaultSteps(), { nonNullable: true, validators: [Validators.required] }),
  });

  readonly decisionForm = new FormGroup({
    reason: new FormControl('', { nonNullable: true, validators: [Validators.required, Validators.minLength(10), Validators.maxLength(2000)] }),
  });

  private readonly tenantEffect = effect(() => {
    const tenantId = this.session.activeTenant()?.id;
    const sequence = ++this.tenantSequence;
    this.detailSequence++;
    this.clearWorkspace();
    if (tenantId) {
      this.loadStyles(tenantId, sequence);
      this.loadRoutes(tenantId, sequence);
    }
  });

  refresh(): void {
    const tenantId = this.session.activeTenant()?.id;
    if (!tenantId) return;
    const sequence = this.tenantSequence;
    this.loadStyles(tenantId, sequence);
    this.loadRoutes(tenantId, sequence);
    const selected = this.selectedRoute();
    if (selected) this.openRoute(selected.id);
  }

  loadStyles(tenantId: string, sequence: number): void {
    this.productApi.listStyles().subscribe({
      next: (response) => {
        if (!this.isCurrent(tenantId, sequence)) return;
        this.styles.set(response.data.data);
      },
      error: () => {
        if (!this.isCurrent(tenantId, sequence)) return;
        this.errorMessage.set('Product styles could not be loaded for the active tenant.');
      },
    });
  }

  loadRoutes(tenantId: string, sequence: number): void {
    this.loading.set(true);
    this.api.listRoutes(this.filterStatus()).subscribe({
      next: (response) => {
        if (!this.isCurrent(tenantId, sequence)) return;
        this.routes.set(response.data.data);
        this.totalRoutes.set(response.data.total);
        this.loading.set(false);
      },
      error: (error: HttpErrorResponse) => {
        if (!this.isCurrent(tenantId, sequence)) return;
        this.loading.set(false);
        this.errorMessage.set(this.apiError(error, 'Manufacturing routes could not be loaded.'));
      },
    });
  }

  applyFilter(): void {
    const tenantId = this.session.activeTenant()?.id;
    if (tenantId) this.loadRoutes(tenantId, this.tenantSequence);
  }

  selectStyle(styleId: string): void {
    const tenantId = this.session.activeTenant()?.id;
    if (!tenantId || !styleId) {
      this.selectedStyle.set(null);
      this.routeForm.controls.style_revision_no.setValue('');
      return;
    }
    const sequence = this.tenantSequence;
    this.productApi.getStyle(styleId).subscribe({
      next: (detail) => {
        if (!this.isCurrent(tenantId, sequence)) return;
        this.selectedStyle.set(detail);
        const current = detail.revisions.find((revision) => revision.revision_no === detail.data.current_revision);
        this.routeForm.controls.style_revision_no.setValue(current ? String(current.revision_no) : '');
      },
      error: (error: HttpErrorResponse) => {
        if (!this.isCurrent(tenantId, sequence)) return;
        this.selectedStyle.set(null);
        this.errorMessage.set(this.apiError(error, 'The selected style revision history could not be loaded.'));
      },
    });
  }

  openRoute(routeId: string): void {
    const tenantId = this.session.activeTenant()?.id;
    if (!tenantId) return;
    const sequence = ++this.detailSequence;
    this.loadingDetail.set(true);
    this.api.getRoute(routeId).subscribe({
      next: (detail) => {
        if (!this.isCurrent(tenantId, this.tenantSequence) || sequence !== this.detailSequence) return;
        this.selectedRoute.set(detail.data);
        this.routeSteps.set(detail.steps);
        this.loadingDetail.set(false);
        this.decisionForm.reset({ reason: '' });
      },
      error: (error: HttpErrorResponse) => {
        if (!this.isCurrent(tenantId, this.tenantSequence) || sequence !== this.detailSequence) return;
        this.loadingDetail.set(false);
        this.errorMessage.set(this.apiError(error, 'The selected route version could not be loaded.'));
      },
    });
  }

  createRoute(): void {
    if (this.routeForm.invalid || this.saving()) {
      this.routeForm.markAllAsTouched();
      return;
    }
    const tenantId = this.session.activeTenant()?.id;
    if (!tenantId) return;

    let steps: ManufacturingRouteStep[];
    try {
      steps = this.parseSteps(this.routeForm.controls.steps_json.value);
    } catch (error) {
      this.errorMessage.set(error instanceof Error ? error.message : 'Route steps are not valid JSON.');
      return;
    }

    const value = this.routeForm.getRawValue();
    const input = {
      style_id: value.style_id,
      style_revision_no: Number(value.style_revision_no),
      version_no: value.version_no,
      route_code: value.route_code.trim().toUpperCase(),
      route_reason: value.route_reason.trim(),
      effective_from: value.effective_from || null,
      effective_to: value.effective_to || null,
    };
    this.saving.set(true);
    this.clearMessages();

    this.api.createRoute(input).subscribe({
      next: ({ data: route }) => {
        if (this.session.activeTenant()?.id !== tenantId) return;
        this.api.addSteps(route.id, steps).subscribe({
          next: () => {
            if (this.session.activeTenant()?.id !== tenantId) return;
            this.saving.set(false);
            this.showCreateForm.set(false);
            this.successMessage.set('Draft route version and its ordered process steps were saved. Submit it for independent approval before production use.');
            this.routeForm.reset({
              style_id: '', style_revision_no: '', version_no: 1, route_code: '',
              route_reason: '', effective_from: '', effective_to: '', steps_json: this.defaultSteps(),
            });
            this.selectedStyle.set(null);
            this.reloadAndOpen(route.id, tenantId);
          },
          error: (error: HttpErrorResponse) => {
            if (this.session.activeTenant()?.id !== tenantId) return;
            this.saving.set(false);
            this.successMessage.set('The draft route header was created. Its steps were not saved; open the draft and retry after correcting the step payload.');
            this.errorMessage.set(this.apiError(error, 'Route steps could not be added to the saved draft.'));
            this.reloadRoutes(tenantId);
            this.openRoute(route.id);
          },
        });
      },
      error: (error: HttpErrorResponse) => {
        if (this.session.activeTenant()?.id !== tenantId) return;
        this.saving.set(false);
        this.errorMessage.set(this.apiError(error, 'The draft route could not be created.'));
      },
    });
  }

  submitSelectedRoute(): void {
    const route = this.selectedRoute();
    const tenantId = this.session.activeTenant()?.id;
    if (!route || !tenantId || route.status !== 'DRAFT' || this.saving()) return;
    this.saving.set(true);
    this.clearMessages();
    this.api.submitRoute(route.id).subscribe({
      next: () => {
        if (this.session.activeTenant()?.id !== tenantId) return;
        this.saving.set(false);
        this.successMessage.set('Route submitted. A different authorized approver must make the route decision.');
        this.reloadAndOpen(route.id, tenantId);
      },
      error: (error: HttpErrorResponse) => {
        if (this.session.activeTenant()?.id !== tenantId) return;
        this.saving.set(false);
        this.errorMessage.set(this.apiError(error, 'The route could not be submitted.'));
      },
    });
  }

  decideSelectedRoute(approve: boolean): void {
    const route = this.selectedRoute();
    const tenantId = this.session.activeTenant()?.id;
    if (!route || !tenantId || route.status !== 'SUBMITTED' || this.decisionForm.invalid || this.saving()) {
      this.decisionForm.markAllAsTouched();
      return;
    }
    const input: ManufacturingRouteDecisionInput = {
      approve,
      reason: this.decisionForm.controls.reason.value.trim(),
    };
    this.saving.set(true);
    this.clearMessages();
    this.api.decideRoute(route.id, input).subscribe({
      next: () => {
        if (this.session.activeTenant()?.id !== tenantId) return;
        this.saving.set(false);
        this.successMessage.set(approve
          ? 'Route approved. The approved version is available for matching technical-pack production orders.'
          : 'Route rejected. Create a new version for correction; the submitted history is preserved.');
        this.reloadAndOpen(route.id, tenantId);
      },
      error: (error: HttpErrorResponse) => {
        if (this.session.activeTenant()?.id !== tenantId) return;
        this.saving.set(false);
        this.errorMessage.set(this.apiError(error, 'The route decision could not be recorded.'));
      },
    });
  }

  private reloadAndOpen(routeId: string, tenantId: string): void {
    this.reloadRoutes(tenantId);
    this.openRoute(routeId);
  }

  private reloadRoutes(tenantId: string): void {
    this.loadRoutes(tenantId, this.tenantSequence);
  }

  private parseSteps(json: string): ManufacturingRouteStep[] {
    let parsed: unknown;
    try {
      parsed = JSON.parse(json);
    } catch {
      throw new Error('Steps must be valid JSON containing an ordered array of route steps.');
    }
    if (!Array.isArray(parsed) || parsed.length < 1 || parsed.length > 120) {
      throw new Error('Enter between 1 and 120 ordered route steps.');
    }
    const allowedDepartments = new Set([
      'PRODUCT_ENGINEERING', 'CUTTING', 'PRINTING', 'EMBROIDERY', 'SEWING', 'WASHING',
      'DYEING', 'SPECIAL_PROCESS', 'FINISHING', 'PRESSING', 'PACKING', 'QUALITY', 'SUBCONTRACT',
    ]);
    return parsed.map((item, index) => {
      if (!item || typeof item !== 'object' || Array.isArray(item)) {
        throw new Error('Every route step must be a JSON object.');
      }
      const step = item as Record<string, unknown>;
      if (typeof step['step_code'] !== 'string' || !step['step_code'].trim()
        || typeof step['department_code'] !== 'string' || !allowedDepartments.has(step['department_code'])
        || typeof step['operation_name'] !== 'string' || !step['operation_name'].trim()
        || typeof step['process_type'] !== 'string' || !step['process_type'].trim()) {
        throw new Error('Each step needs step_code, a supported department_code, operation_name and process_type.');
      }
      if (step['is_optional'] === true && (!step['condition_expression'] || typeof step['condition_expression'] !== 'object')) {
        throw new Error('Every optional step must include a versioned condition_expression.');
      }
      return {
        step_code: step['step_code'].trim().toUpperCase(),
        department_code: step['department_code'],
        operation_name: step['operation_name'].trim(),
        process_type: step['process_type'].trim().toUpperCase(),
        is_optional: step['is_optional'] === true,
        condition_expression: (step['condition_expression'] as Record<string, unknown> | undefined) ?? null,
        predecessor_step_no: typeof step['predecessor_step_no'] === 'number' ? step['predecessor_step_no'] : null,
        subcontract_allowed: step['subcontract_allowed'] === true,
        quality_gate: step['quality_gate'] === true,
        standard_minutes: typeof step['standard_minutes'] === 'number' ? step['standard_minutes'] : null,
        required_skill_code: typeof step['required_skill_code'] === 'string' ? step['required_skill_code'] : null,
        work_instruction_reference: typeof step['work_instruction_reference'] === 'string' ? step['work_instruction_reference'] : null,
      };
    });
  }

  private defaultSteps(): string {
    return JSON.stringify([
      {
        step_code: 'CUT-001',
        department_code: 'CUTTING',
        operation_name: 'Fabric spreading and panel cutting',
        process_type: 'CUTTING',
        is_optional: false,
        predecessor_step_no: null,
        quality_gate: false,
        standard_minutes: 2.5,
        required_skill_code: 'CUTTING_OPERATOR',
      },
      {
        step_code: 'EMB-001',
        department_code: 'EMBROIDERY',
        operation_name: 'Apply approved embroidery artwork',
        process_type: 'EMBELLISHMENT',
        is_optional: true,
        condition_expression: {
          version: 1,
          all: [{ field: 'material_direction.requires_embroidery', operator: 'equals', value: true }],
        },
        predecessor_step_no: 1,
        quality_gate: true,
        standard_minutes: 4,
        required_skill_code: 'EMBROIDERY_OPERATOR',
      },
      {
        step_code: 'SEW-001',
        department_code: 'SEWING',
        operation_name: 'Assemble garment shell',
        process_type: 'SEWING',
        is_optional: false,
        predecessor_step_no: 2,
        quality_gate: true,
        standard_minutes: 18,
        required_skill_code: 'SEWING_OPERATOR',
      },
    ], null, 2);
  }

  private isCurrent(tenantId: string, sequence: number): boolean {
    return this.session.activeTenant()?.id === tenantId && this.tenantSequence === sequence;
  }

  private clearWorkspace(): void {
    this.styles.set([]);
    this.selectedStyle.set(null);
    this.routes.set([]);
    this.selectedRoute.set(null);
    this.routeSteps.set([]);
    this.totalRoutes.set(0);
    this.loading.set(false);
    this.loadingDetail.set(false);
    this.errorMessage.set(null);
    this.successMessage.set(null);
  }

  private clearMessages(): void {
    this.errorMessage.set(null);
    this.successMessage.set(null);
  }

  private apiError(error: HttpErrorResponse, fallback: string): string {
    if (error.status === 403) return error.error?.message ?? 'Your current tenant role or resource scope does not permit this route action.';
    if (error.status === 422) return error.error?.message ?? 'The route does not satisfy its workflow validation rules.';
    if (error.status === 404) return 'The route or style record is not available in the active tenant.';
    return error.error?.message ?? fallback;
  }

  statusLabel(status: string): string {
    return status.replaceAll('_', ' ');
  }
}

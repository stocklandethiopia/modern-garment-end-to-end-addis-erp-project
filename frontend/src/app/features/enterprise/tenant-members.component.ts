import { DatePipe } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { finalize } from 'rxjs';

import { AuthSessionService } from '../../core/auth/auth-session.service';
import { TenantAccessScopeInput, TenantInvitation, TenantMember, TenantMemberAccessProfile, TenantMemberService, TenantResourceScopeGrant, TenantResourcePermission, TenantResourceScopeType, TenantDomainRoleAssignment, TenantDomainRoleCode, TenantDomainRoleInput } from './tenant-member.service';

@Component({
  selector: 'app-tenant-members',
  standalone: true,
  imports: [DatePipe, ReactiveFormsModule],
  templateUrl: './tenant-members.component.html',
  styleUrl: './tenant-members.component.css',
})
export class TenantMembersComponent implements OnInit {
  private readonly formBuilder = inject(FormBuilder);
  private readonly service = inject(TenantMemberService);
  readonly session = inject(AuthSessionService);

  readonly members = signal<TenantMember[]>([]);
  readonly invitations = signal<TenantInvitation[]>([]);
  readonly loading = signal(false);
  readonly saving = signal(false);
  readonly error = signal('');
  readonly notice = signal('');
  readonly showAddForm = signal(false);
  readonly showInviteForm = signal(false);

  readonly scopeMember = signal<TenantMember | null>(null);
  readonly accessProfile = signal<TenantMemberAccessProfile | null>(null);
  readonly loadingAccessProfile = signal(false);
  readonly savingAccess = signal(false);
  readonly showScopeGrantForm = signal(false);
  private accessProfileRequestSequence = 0;

  readonly scopeModeForm = this.formBuilder.nonNullable.group({
    scope_mode: ['SCOPED' as 'TENANT_WIDE' | 'SCOPED', Validators.required],
    reason: ['', [Validators.required, Validators.minLength(10), Validators.maxLength(500)]],
  });

  readonly scopeGrantForm = this.formBuilder.nonNullable.group({
    scope_type: ['CUSTOMER' as TenantResourceScopeType, Validators.required],
    scope_id: ['', Validators.pattern(/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i)],
    scope_code: ['', Validators.maxLength(160)],
    permission_code: ['READ' as TenantResourcePermission, Validators.required],
    valid_from: [''],
    valid_to: [''],
    grant_reason: ['', [Validators.required, Validators.minLength(10), Validators.maxLength(500)]],
  });

  readonly codeBasedScopeTypes: TenantResourceScopeType[] = ['MARKET', 'CHANNEL'];
  readonly scopeTypes: TenantResourceScopeType[] = [
    'CUSTOMER', 'ENTITY', 'SITE', 'BRAND', 'DEPARTMENT', 'WAREHOUSE', 'MARKET', 'CHANNEL',
  ];

  readonly domainRoleAssignments = signal<TenantDomainRoleAssignment[]>([]);
  readonly loadingDomainRoles = signal(false);
  readonly savingDomainRole = signal(false);
  readonly showDomainRoleForm = signal(false);
  readonly domainRoleOptions: TenantDomainRoleCode[] = [
    'CUSTOMER_MASTER_DATA_MANAGER', 'CUSTOMER_MASTER_DATA_APPROVER',
    'SALES_MANAGER', 'SALES_DIRECTOR', 'WHOLESALE_MANAGER', 'RETAIL_MANAGER', 'STORE_MANAGER',
    'PROCUREMENT_MANAGER', 'SOURCING_MANAGER', 'SUPPLIER_QUALITY_MANAGER', 'PROCUREMENT_OFFICER', 'PROCUREMENT_APPROVER',
    'WAREHOUSE_MANAGER', 'WAREHOUSE_RECEIVER', 'INVENTORY_MANAGER', 'MATERIAL_CONTROLLER', 'INVENTORY_OPERATOR',
    'QUALITY_INSPECTOR', 'QUALITY_MANAGER', 'QUALITY_HEAD', 'PROCESS_IMPROVEMENT_MANAGER', 'ASSIGNED_ACTION_OWNER',
    'INDUSTRIAL_ENGINEER', 'IE_MANAGER', 'PRODUCT_ENGINEERING_MANAGER', 'FACTORY_MANAGER',
    'PRODUCTION_PLANNER', 'PRODUCTION_MANAGER', 'PRODUCTION_SUPERVISOR', 'LINE_SUPERVISOR', 'FACTORY_OPERATOR',
    'MAINTENANCE_MANAGER', 'SKILLS_ASSESSOR', 'TRAINING_MANAGER', 'HR_MANAGER', 'CREDIT_CONTROLLER',
    'CREDIT_MANAGER', 'FINANCE_MANAGER', 'FINANCE_DIRECTOR', 'FINANCIAL_CONTROLLER', 'CHIEF_ACCOUNTANT',
    'ACCOUNTANT', 'PAYROLL_MANAGER', 'HR_DIRECTOR', 'LEGAL_COUNSEL', 'DOCUMENT_CONTROLLER',
    'DEPARTMENT_MANAGER', 'BUSINESS_USER', 'DOMAIN_APPROVER', 'DOMAIN_MANAGER', 'PROCESS_OWNER',
    'ORDER_FULFILMENT_MANAGER', 'DISTRIBUTION_MANAGER', 'LOGISTICS_MANAGER', 'STORE_OPERATOR',
    'ETHIOPIA_COMPLIANCE_OWNER', 'TAX_REVIEWER', 'CUSTOMS_REVIEWER', 'HR_COMPLIANCE',
    'STATUTORY_ACTIVATOR', 'COMPLIANCE_AUDITOR', 'REGULATORY_RESEARCHER',
  ];

  readonly domainRoleForm = this.formBuilder.nonNullable.group({
    role_code: ['CUSTOMER_MASTER_DATA_MANAGER' as TenantDomainRoleCode, Validators.required],
    valid_from: [''],
    valid_to: [''],
    grant_reason: ['', [Validators.required, Validators.minLength(10), Validators.maxLength(2000)]],
  });

  readonly form = this.formBuilder.nonNullable.group({
    email: ['', [Validators.required, Validators.email, Validators.maxLength(254)]],
    membership_role: ['MEMBER' as 'ADMIN' | 'MEMBER', Validators.required],
    reason: ['', [Validators.required, Validators.minLength(10), Validators.maxLength(2000)]],
  });

  readonly invitationForm = this.formBuilder.nonNullable.group({
    email: ['', [Validators.required, Validators.email, Validators.maxLength(254)]],
    membership_role: ['MEMBER' as 'ADMIN' | 'MEMBER', Validators.required],
    reason: ['', [Validators.required, Validators.minLength(10), Validators.maxLength(2000)]],
  });

  ngOnInit(): void {
    this.refresh();
  }

  canManage(): boolean {
    return ['OWNER', 'ADMIN'].includes(this.session.activeTenant()?.membership_role ?? '');
  }

  isOwner(): boolean {
    return this.session.activeTenant()?.membership_role === 'OWNER';
  }

  isSelf(member: TenantMember): boolean {
    return member.user_id === this.session.user()?.id;
  }

  refresh(): void {
    this.loading.set(true);
    this.error.set('');
    this.service.list().pipe(finalize(() => this.loading.set(false))).subscribe({
      next: (response) => this.members.set(response.data.data),
      error: () => this.error.set('Unable to load tenant members. Check your access and connection, then retry.'),
    });
    if (this.canManage()) {
      this.service.listInvitations().subscribe({
        next: (response) => this.invitations.set(response.data.data),
        error: () => this.error.set('Unable to load tenant invitations. Check your access and connection, then retry.'),
      });
    }
  }

  openAccessScopes(member: TenantMember): void {
    if (!this.canManage() || member.membership_role === 'OWNER' || member.status !== 'ACTIVE') return;

    this.accessProfileRequestSequence += 1;
    this.scopeMember.set(member);
    this.accessProfile.set(null);
    this.showScopeGrantForm.set(false);
    this.error.set('');
    this.loadAccessProfile(member);
    this.loadDomainRoleAssignments(member);
  }

  closeAccessScopes(): void {
    this.accessProfileRequestSequence += 1;
    this.scopeMember.set(null);
    this.accessProfile.set(null);
    this.showScopeGrantForm.set(false);
    this.domainRoleAssignments.set([]);
    this.showDomainRoleForm.set(false);
    this.loadingAccessProfile.set(false);
    this.loadingDomainRoles.set(false);
    this.savingAccess.set(false);
    this.savingDomainRole.set(false);
  }

  private loadAccessProfile(member = this.scopeMember()): void {
    if (!member || !this.canManage()) return;

    const requestId = ++this.accessProfileRequestSequence;
    this.loadingAccessProfile.set(true);
    this.service.accessProfile(member.user_id).subscribe({
      next: (response) => {
        if (requestId !== this.accessProfileRequestSequence || this.scopeMember()?.user_id !== member.user_id) return;
        this.accessProfile.set(response.data);
        this.scopeModeForm.reset({
          scope_mode: response.data.scope_mode,
          reason: '',
        });
        this.loadingAccessProfile.set(false);
      },
      error: (response: { error?: { message?: string } }) => {
        if (requestId !== this.accessProfileRequestSequence || this.scopeMember()?.user_id !== member.user_id) return;
        this.loadingAccessProfile.set(false);
        this.error.set(response.error?.message ?? 'The member access profile could not be loaded.');
      },
    });
  }

  private loadDomainRoleAssignments(member: TenantMember): void {
    if (!this.canManage() || member.membership_role !== 'MEMBER') {
      this.domainRoleAssignments.set([]);
      return;
    }

    this.loadingDomainRoles.set(true);
    this.service.domainRoleAssignments(member.user_id).subscribe({
      next: (response) => {
        if (this.scopeMember()?.user_id !== member.user_id) return;
        this.domainRoleAssignments.set(response.data.data);
        this.loadingDomainRoles.set(false);
      },
      error: (response: { error?: { message?: string } }) => {
        if (this.scopeMember()?.user_id !== member.user_id) return;
        this.loadingDomainRoles.set(false);
        this.error.set(response.error?.message ?? 'Domain role assignments could not be loaded.');
      },
    });
  }

  requestDomainRole(): void {
    const member = this.scopeMember();
    if (!member || member.membership_role !== 'MEMBER' || !this.canManage()
      || this.domainRoleForm.invalid || this.savingDomainRole()) {
      this.domainRoleForm.markAllAsTouched();
      return;
    }

    const raw = this.domainRoleForm.getRawValue();
    const input: TenantDomainRoleInput = {
      user_id: member.user_id,
      role_code: raw.role_code,
      valid_from: raw.valid_from || null,
      valid_to: raw.valid_to || null,
      grant_reason: raw.grant_reason.trim(),
    };

    this.savingDomainRole.set(true);
    this.error.set('');
    this.service.requestDomainRole(input).subscribe({
      next: () => {
        this.savingDomainRole.set(false);
        this.showDomainRoleForm.set(false);
        this.domainRoleForm.reset({
          role_code: 'CUSTOMER_MASTER_DATA_MANAGER',
          valid_from: '',
          valid_to: '',
          grant_reason: '',
        });
        this.notice.set('Domain role requested as PENDING. The tenant owner must independently approve it before the role is effective.');
        this.loadDomainRoleAssignments(member);
      },
      error: (response: { error?: { message?: string; errors?: Record<string, string[]> } }) => {
        this.savingDomainRole.set(false);
        this.error.set(response.error?.errors?.['role_code']?.[0]
          ?? response.error?.errors?.['user_id']?.[0]
          ?? response.error?.message
          ?? 'The domain role could not be requested.');
      },
    });
  }

  approveDomainRole(assignment: TenantDomainRoleAssignment): void {
    const member = this.scopeMember();
    const actorId = this.session.user()?.id;
    if (!member || !this.isOwner() || assignment.status !== 'PENDING'
      || assignment.granted_by === actorId || assignment.user_id === actorId || this.savingDomainRole()) return;

    const reason = window.prompt('Enter an independent approval reason (at least 10 characters):');
    if (!reason || reason.trim().length < 10) return;

    this.savingDomainRole.set(true);
    this.error.set('');
    this.service.approveDomainRole(assignment.id, reason.trim()).subscribe({
      next: () => {
        this.savingDomainRole.set(false);
        this.notice.set('Domain role approved by the tenant owner and recorded in the audit history.');
        this.loadDomainRoleAssignments(member);
      },
      error: (response: { error?: { message?: string } }) => {
        this.savingDomainRole.set(false);
        this.error.set(response.error?.message ?? 'The domain role could not be approved.');
      },
    });
  }

  revokeDomainRole(assignment: TenantDomainRoleAssignment): void {
    const member = this.scopeMember();
    if (!member || !this.canManage() || !['PENDING', 'ACTIVE'].includes(assignment.status)
      || this.savingDomainRole()) return;

    const reason = window.prompt('Enter a reason (at least 10 characters) for revoking this domain role:');
    if (!reason || reason.trim().length < 10) return;

    this.savingDomainRole.set(true);
    this.error.set('');
    this.service.revokeDomainRole(assignment.id, reason.trim()).subscribe({
      next: () => {
        this.savingDomainRole.set(false);
        this.notice.set('Domain role revoked. The assignment and revocation reason remain in the audit history.');
        this.loadDomainRoleAssignments(member);
      },
      error: (response: { error?: { message?: string } }) => {
        this.savingDomainRole.set(false);
        this.error.set(response.error?.message ?? 'The domain role could not be revoked.');
      },
    });
  }

  usesScopeCode(): boolean {
    return this.codeBasedScopeTypes.includes(this.scopeGrantForm.controls.scope_type.value);
  }

  setScopeType(scopeType: TenantResourceScopeType): void {
    this.scopeGrantForm.controls.scope_type.setValue(scopeType);
    this.scopeGrantForm.controls.scope_id.setValue('');
    this.scopeGrantForm.controls.scope_code.setValue('');
  }

  saveScopeMode(): void {
    const member = this.scopeMember();
    if (!member || this.scopeModeForm.invalid || this.savingAccess()) {
      this.scopeModeForm.markAllAsTouched();
      return;
    }

    const { scope_mode, reason } = this.scopeModeForm.getRawValue();
    this.savingAccess.set(true);
    this.error.set('');
    this.service.setAccessMode(member.user_id, scope_mode, reason.trim()).subscribe({
      next: () => {
        this.savingAccess.set(false);
        this.notice.set(scope_mode === 'SCOPED'
          ? 'Member changed to explicit resource-scoped access. Only granted targets and permissions are available.'
          : 'Member changed to tenant-wide access. The change is recorded in the tenant audit history.');
        this.loadAccessProfile(member);
      },
      error: (response: { error?: { message?: string } }) => {
        this.savingAccess.set(false);
        this.error.set(response.error?.message ?? 'The member access mode could not be changed.');
      },
    });
  }

  grantAccessScope(): void {
    const member = this.scopeMember();
    if (!member || this.scopeGrantForm.invalid || this.savingAccess()) {
      this.scopeGrantForm.markAllAsTouched();
      return;
    }

    const raw = this.scopeGrantForm.getRawValue();
    const codeBased = this.codeBasedScopeTypes.includes(raw.scope_type);
    if (codeBased && !raw.scope_code.trim()) {
      this.error.set('Enter the market or channel code for this resource grant.');
      return;
    }
    if (!codeBased && !raw.scope_id.trim()) {
      this.error.set('Enter the tenant-owned resource ID for this grant.');
      return;
    }

    const input: TenantAccessScopeInput = {
      scope_type: raw.scope_type,
      scope_id: codeBased ? null : raw.scope_id.trim(),
      scope_code: codeBased ? raw.scope_code.trim().toUpperCase() : null,
      permission_code: raw.permission_code,
      valid_from: raw.valid_from || null,
      valid_to: raw.valid_to || null,
      grant_reason: raw.grant_reason.trim(),
    };

    this.savingAccess.set(true);
    this.error.set('');
    this.service.grantAccessScope(member.user_id, input).subscribe({
      next: () => {
        this.savingAccess.set(false);
        this.showScopeGrantForm.set(false);
        this.scopeGrantForm.reset({
          scope_type: 'CUSTOMER',
          scope_id: '',
          scope_code: '',
          permission_code: 'READ',
          valid_from: '',
          valid_to: '',
          grant_reason: '',
        });
        this.notice.set('Resource scope granted and audited. The database validated ownership and type of the target resource.');
        this.loadAccessProfile(member);
      },
      error: (response: { error?: { message?: string; errors?: Record<string, string[]> } }) => {
        this.savingAccess.set(false);
        this.error.set(response.error?.errors?.['scope_id']?.[0]
          ?? response.error?.errors?.['scope_code']?.[0]
          ?? response.error?.message
          ?? 'The resource scope could not be granted.');
      },
    });
  }

  revokeAccessScope(grant: TenantResourceScopeGrant): void {
    const member = this.scopeMember();
    if (!member || grant.status !== 'ACTIVE' || this.savingAccess()) return;

    const reason = window.prompt('Enter a reason (at least 10 characters) for revoking this resource scope:');
    if (!reason || reason.trim().length < 10) return;

    this.savingAccess.set(true);
    this.error.set('');
    this.service.revokeAccessScope(member.user_id, grant.id, reason.trim()).subscribe({
      next: () => {
        this.savingAccess.set(false);
        this.notice.set('Resource scope revoked. The grant and revocation reason remain in the audit history.');
        this.loadAccessProfile(member);
      },
      error: (response: { error?: { message?: string } }) => {
        this.savingAccess.set(false);
        this.error.set(response.error?.message ?? 'The resource scope could not be revoked.');
      },
    });
  }

  scopeTarget(grant: TenantResourceScopeGrant): string {
    return grant.scope_code || grant.scope_id || '—';
  }

  invite(): void {
    if (this.invitationForm.invalid || this.saving()) {
      this.invitationForm.markAllAsTouched();
      return;
    }

    const value = this.invitationForm.getRawValue();
    this.saving.set(true);
    this.error.set('');
    this.notice.set('');

    this.service.invite(value).pipe(finalize(() => this.saving.set(false))).subscribe({
      next: () => {
        this.invitationForm.reset({ email: '', membership_role: 'MEMBER', reason: '' });
        this.showInviteForm.set(false);
        this.notice.set('Invitation recorded. Email delivery is processed after the database transaction commits. Check the invitation status below.');
        this.refresh();
      },
      error: (response: { error?: { message?: string; errors?: Record<string, string[]> } }) => {
        this.error.set(response.error?.errors?.['email']?.[0] ?? response.error?.message ?? 'The invitation could not be created.');
      },
    });
  }

  resendInvitation(invitation: TenantInvitation): void {
    if (!this.canManage() || !['PENDING', 'DELIVERY_FAILED'].includes(invitation.status) || this.saving()) {
      return;
    }

    const reason = window.prompt('Enter a reason (at least 10 characters) for replacing and resending this single-use invitation:');
    if (!reason || reason.trim().length < 10) {
      return;
    }

    this.saving.set(true);
    this.error.set('');
    this.service.resendInvitation(invitation.id, reason.trim())
      .pipe(finalize(() => this.saving.set(false)))
      .subscribe({
        next: () => {
          this.notice.set('A replacement single-use invitation was issued. The previous token is invalid.');
          this.refresh();
        },
        error: (response: { error?: { message?: string } }) => this.error.set(response.error?.message ?? 'The invitation could not be resent.'),
      });
  }

  revokeInvitation(invitation: TenantInvitation): void {
    if (!this.canManage() || !['PENDING', 'DELIVERY_FAILED'].includes(invitation.status) || this.saving()) {
      return;
    }

    const reason = window.prompt('Enter a reason (at least 10 characters) for revoking this invitation:');
    if (!reason || reason.trim().length < 10) {
      return;
    }

    this.saving.set(true);
    this.error.set('');
    this.service.revokeInvitation(invitation.id, reason.trim())
      .pipe(finalize(() => this.saving.set(false)))
      .subscribe({
        next: () => {
          this.notice.set('Invitation revoked; its token can no longer be accepted.');
          this.refresh();
        },
        error: (response: { error?: { message?: string } }) => this.error.set(response.error?.message ?? 'The invitation could not be revoked.'),
      });
  }

  add(): void {
    if (this.form.invalid || this.saving()) {
      this.form.markAllAsTouched();
      return;
    }

    const value = this.form.getRawValue();
    this.saving.set(true);
    this.error.set('');
    this.notice.set('');

    this.service.add(value).pipe(finalize(() => this.saving.set(false))).subscribe({
      next: () => {
        this.form.reset({ email: '', membership_role: 'MEMBER', reason: '' });
        this.showAddForm.set(false);
        this.notice.set('Tenant membership added and audited.');
        this.refresh();
      },
      error: (response: { error?: { message?: string; errors?: Record<string, string[]> } }) => {
        this.error.set(response.error?.errors?.['email']?.[0] ?? response.error?.message ?? 'The member could not be added.');
      },
    });
  }

  changeRole(member: TenantMember, role: 'ADMIN' | 'MEMBER'): void {
    if (!this.isOwner() || member.membership_role === 'OWNER' || member.status !== 'ACTIVE') {
      return;
    }

    const reason = window.prompt('Enter a reason (at least 10 characters) for the role change:');
    if (!reason || reason.trim().length < 10) {
      return;
    }

    this.saving.set(true);
    this.error.set('');
    this.service.changeRole(member.user_id, { membership_role: role, reason: reason.trim() })
      .pipe(finalize(() => this.saving.set(false)))
      .subscribe({
        next: () => {
          this.notice.set('Member role updated and audited.');
          this.refresh();
        },
        error: (response: { error?: { message?: string } }) => this.error.set(response.error?.message ?? 'The role could not be changed.'),
      });
  }

  revoke(member: TenantMember): void {
    if (!this.canManage() || member.membership_role === 'OWNER' || this.isSelf(member) || member.status !== 'ACTIVE') {
      return;
    }

    const reason = window.prompt('Enter a reason (at least 10 characters) for revoking this membership:');
    if (!reason || reason.trim().length < 10) {
      return;
    }

    this.saving.set(true);
    this.error.set('');
    this.service.revoke(member.user_id, reason.trim())
      .pipe(finalize(() => this.saving.set(false)))
      .subscribe({
        next: () => {
          this.notice.set('Membership revoked. Its history remains recorded.');
          this.refresh();
        },
        error: (response: { error?: { message?: string } }) => this.error.set(response.error?.message ?? 'The membership could not be revoked.'),
      });
  }

  reinstate(member: TenantMember): void {
    if (!this.canManage() || member.status !== 'REVOKED' || (member.membership_role === 'ADMIN' && !this.isOwner())) {
      return;
    }

    const reason = window.prompt('Enter a reason (at least 10 characters) for reinstating this membership:');
    if (!reason || reason.trim().length < 10) {
      return;
    }

    const role = member.membership_role === 'ADMIN' && this.isOwner() ? 'ADMIN' : 'MEMBER';
    this.saving.set(true);
    this.error.set('');
    this.service.add({ email: member.email, membership_role: role, reason: reason.trim() })
      .pipe(finalize(() => this.saving.set(false)))
      .subscribe({
        next: () => {
          this.notice.set('Membership reinstated and audited.');
          this.refresh();
        },
        error: (response: { error?: { message?: string } }) => this.error.set(response.error?.message ?? 'The membership could not be reinstated.'),
      });
  }
}

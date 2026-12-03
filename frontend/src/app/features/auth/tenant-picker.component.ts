import { Component, inject } from '@angular/core';
import { Router } from '@angular/router';

import { AuthSessionService } from '../../core/auth/auth-session.service';

@Component({
  selector: 'app-tenant-picker',
  standalone: true,
  templateUrl: './tenant-picker.component.html',
  styleUrl: './tenant-picker.component.css',
})
export class TenantPickerComponent {
  readonly session = inject(AuthSessionService);
  private readonly router = inject(Router);

  choose(tenantId: string): void {
    if (this.session.selectTenant(tenantId)) void this.router.navigateByUrl('/');
  }

  signOut(): void {
    this.session.logout().subscribe();
  }
}
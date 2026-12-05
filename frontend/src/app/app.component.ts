import { Component, inject } from '@angular/core';
import { Router, RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';

import { AuthSessionService } from './core/auth/auth-session.service';
import { LoginComponent } from './features/auth/login.component';
import { TenantPickerComponent } from './features/auth/tenant-picker.component';

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [RouterLink, RouterLinkActive, RouterOutlet, LoginComponent, TenantPickerComponent],
  templateUrl: './app.component.html',
  styleUrl: './app.component.css',
})
export class AppComponent {
  readonly session = inject(AuthSessionService);
  private readonly router = inject(Router);

  readonly navigation = [
    { label: 'Overview', path: '/', icon: '◫' },
    { label: 'Legal entities', path: '/enterprise/legal-entities', icon: '▦' },
    { label: 'Members & access', path: '/enterprise/members', icon: '◎' },
    { label: 'Business sites & nodes', path: '/enterprise/sites', icon: '⌖' },
    { label: 'Organization structure', path: '/enterprise/organization-structure', icon: '⌘' },
    { label: 'Customer accounts', path: '/distribution/customer-accounts', icon: '◉' },
    { label: 'Initiatives & opportunities', path: '/product/initiatives', icon: '⌁' },
    { label: 'Market insight register', path: '/product/market-insights', icon: '◉' },
    { label: 'Merchandising dashboard', path: '/product/merchandising-dashboard', icon: '▤' },
    { label: 'Evidence requirement policies', path: '/product/evidence-policies', icon: '◈' },
    { label: 'Brand & range planning', path: '/product/brand-range', icon: '◇' },
    { label: 'Product development studio', path: '/product/product-development', icon: '✳' },
    { label: 'Measurement & pattern engineering', path: '/product/technical-development', icon: '▦' },
    { label: 'Sample room & fit review', path: '/product/sample-fit', icon: '✓' },
    { label: 'Demand & commercial planning', path: '/product/planning-workbench', icon: '∑' },
    { label: 'Manufacturing route governance', path: '/manufacturing/routes', icon: '⇢' },
    { label: 'Regulatory source governance', path: '/localization/regulatory-sources', icon: '§' },
  ];

  readonly domainGroups = [
    {
      label: 'Product & commercial',
      items: ['Design studio & PLM', 'Industrial engineering'],
    },
    {
      label: 'Supply & operations',
      items: ['Procurement & materials', 'Factory execution', 'Quality & HSE'],
    },
    {
      label: 'Enterprise',
      items: ['Warehouse & distribution', 'Sales channels & retail', 'Finance & treasury', 'People & payroll'],
    },
    {
      label: 'Intelligence',
      items: ['Analytics & control tower', 'Integrations & AI governance'],
    },
  ];

  changeTenant(tenantId: string): void {
    if (this.session.selectTenant(tenantId)) void this.router.navigateByUrl('/');
  }

  enterPlatform(): void {
    this.session.clearActiveTenant();
    void this.router.navigateByUrl('/platform/tenants');
  }

  signOut(): void {
    this.session.logout().subscribe();
  }
}

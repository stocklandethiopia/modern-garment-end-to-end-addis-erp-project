import { Routes } from '@angular/router';

import { platformAdminGuard, platformLandingGuard, platformOperatorGuard, tenantWorkspaceGuard } from './core/auth/auth.guards';

import { OverviewComponent } from './pages/overview/overview.component';
import { LegalEntitiesComponent } from './features/enterprise/legal-entities.component';
import { TenantMembersComponent } from './features/enterprise/tenant-members.component';
import { BusinessSitesComponent } from './features/enterprise/business-sites.component';
import { OrganizationStructureComponent } from './features/enterprise/organization-structure.component';
import { InitiativesComponent } from './features/merchandising/initiatives.component';
import { MarketInsightsComponent } from './features/merchandising/market-insights.component';
import { MerchandisingDashboardComponent } from './features/merchandising/merchandising-dashboard.component';
import { EvidencePolicyWorkbenchComponent } from './features/merchandising/evidence-policy-workbench.component';
import { PlanningWorkbenchComponent } from './features/merchandising/planning-workbench.component';
import { RangePlanningComponent } from './features/merchandising/range-planning.component';
import { ProductDevelopmentComponent } from './features/product-development/product-development.component';
import { TechnicalProductDevelopmentComponent } from './features/product-development/technical-product-development.component';
import { SampleFitComponent } from './features/product-development/sample-fit.component';
import { ManufacturingRoutesComponent } from './features/manufacturing/manufacturing-routes.component';
import { PlatformOperatorsComponent } from './features/platform/platform-operators.component';
import { PlatformTenantsComponent } from './features/platform/platform-tenants.component';
import { RegulatoryWorkbenchComponent } from './features/localization/regulatory-workbench.component';
import { CustomerAccountsComponent } from './features/distribution/customer-accounts.component';

export const routes: Routes = [
  { path: '', component: OverviewComponent, canActivate: [platformLandingGuard], title: 'Overview · Modern Garment ERP' },
  { path: 'enterprise/members', component: TenantMembersComponent, canActivate: [tenantWorkspaceGuard], title: 'Tenant members · Modern Garment ERP' },
  { path: 'enterprise/legal-entities', component: LegalEntitiesComponent, canActivate: [tenantWorkspaceGuard], title: 'Legal entities · Modern Garment ERP' },
  { path: 'enterprise/sites', component: BusinessSitesComponent, canActivate: [tenantWorkspaceGuard], title: 'Business sites · Modern Garment ERP' },
  { path: 'enterprise/organization-structure', component: OrganizationStructureComponent, canActivate: [tenantWorkspaceGuard], title: 'Organization structure · Modern Garment ERP' },
  { path: 'distribution/customer-accounts', component: CustomerAccountsComponent, canActivate: [tenantWorkspaceGuard], title: 'Customer accounts · Modern Garment ERP' },
  { path: 'platform/tenants', component: PlatformTenantsComponent, canActivate: [platformOperatorGuard], title: 'Platform tenant register · Modern Garment ERP' },
  { path: 'platform/operators', component: PlatformOperatorsComponent, canActivate: [platformAdminGuard], title: 'Platform operators · Modern Garment ERP' },
  { path: 'localization/regulatory-sources', component: RegulatoryWorkbenchComponent, canActivate: [tenantWorkspaceGuard], title: 'Regulatory source governance · Modern Garment ERP' },
  { path: 'product/initiatives', component: InitiativesComponent, canActivate: [tenantWorkspaceGuard], title: 'Initiatives · Modern Garment ERP' },
  { path: 'product/market-insights', component: MarketInsightsComponent, canActivate: [tenantWorkspaceGuard], title: 'Market insights · Modern Garment ERP' },
  { path: 'product/merchandising-dashboard', component: MerchandisingDashboardComponent, canActivate: [tenantWorkspaceGuard], title: 'Merchandising dashboard · Modern Garment ERP' },
  { path: 'product/evidence-policies', component: EvidencePolicyWorkbenchComponent, canActivate: [tenantWorkspaceGuard], title: 'Evidence requirements · Modern Garment ERP' },
  { path: 'product/brand-range', component: RangePlanningComponent, canActivate: [tenantWorkspaceGuard], title: 'Brand & range planning · Modern Garment ERP' },
  { path: 'product/product-development', component: ProductDevelopmentComponent, canActivate: [tenantWorkspaceGuard], title: 'Product development studio · Modern Garment ERP' },
  { path: 'product/technical-development', component: TechnicalProductDevelopmentComponent, canActivate: [tenantWorkspaceGuard], title: 'Measurement & pattern engineering · Modern Garment ERP' },
  { path: 'product/sample-fit', component: SampleFitComponent, canActivate: [tenantWorkspaceGuard], title: 'Sample room & fit review · Modern Garment ERP' },
  { path: 'product/planning-workbench', component: PlanningWorkbenchComponent, canActivate: [tenantWorkspaceGuard], title: 'Demand & commercial planning · Modern Garment ERP' },
  { path: 'manufacturing/routes', component: ManufacturingRoutesComponent, canActivate: [tenantWorkspaceGuard], title: 'Manufacturing route governance · Modern Garment ERP' },
  { path: '**', redirectTo: '' },
];
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const LEGACY_ROLE_CODES = [
    'PROCUREMENT_MANAGER',
    'SOURCING_MANAGER',
    'SUPPLIER_QUALITY_MANAGER',
    'PROCUREMENT_OFFICER',
    'PROCUREMENT_APPROVER',
    'WAREHOUSE_MANAGER',
    'WAREHOUSE_RECEIVER',
    'INVENTORY_MANAGER',
    'MATERIAL_CONTROLLER',
    'INVENTORY_OPERATOR',
    'QUALITY_INSPECTOR',
    'QUALITY_MANAGER',
    'QUALITY_HEAD',
    'PROCESS_IMPROVEMENT_MANAGER',
    'ASSIGNED_ACTION_OWNER',
    'INDUSTRIAL_ENGINEER',
    'IE_MANAGER',
    'PRODUCT_ENGINEERING_MANAGER',
    'FACTORY_MANAGER',
    'PRODUCTION_PLANNER',
    'PRODUCTION_MANAGER',
    'PRODUCTION_SUPERVISOR',
    'LINE_SUPERVISOR',
    'FACTORY_OPERATOR',
    'MAINTENANCE_MANAGER',
    'SKILLS_ASSESSOR',
    'TRAINING_MANAGER',
    'HR_MANAGER',
    'SALES_MANAGER',
    'WHOLESALE_MANAGER',
    'RETAIL_MANAGER',
    'STORE_MANAGER',
    'CREDIT_CONTROLLER',
    'CREDIT_MANAGER',
    'FINANCE_MANAGER',
    'FINANCE_DIRECTOR',
    'FINANCIAL_CONTROLLER',
    'CHIEF_ACCOUNTANT',
    'ACCOUNTANT',
    'PAYROLL_MANAGER',
    'HR_DIRECTOR',
    'LEGAL_COUNSEL',
    'DOCUMENT_CONTROLLER',
    'DEPARTMENT_MANAGER',
    'BUSINESS_USER',
    'DOMAIN_APPROVER',
    'DOMAIN_MANAGER',
    'PROCESS_OWNER',
    'ORDER_FULFILMENT_MANAGER',
    'DISTRIBUTION_MANAGER',
    'LOGISTICS_MANAGER',
    'STORE_OPERATOR'
    ];

    private const REGULATORY_ROLE_CODES = [
    'ETHIOPIA_COMPLIANCE_OWNER',
    'TAX_REVIEWER',
    'CUSTOMS_REVIEWER',
    'HR_COMPLIANCE',
    'STATUTORY_ACTIVATOR',
    'COMPLIANCE_AUDITOR',
    'REGULATORY_RESEARCHER'
    ];

    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Regulatory domain roles require PostgreSQL.');
        }

        DB::unprepared(<<<'SQL'
ALTER TABLE public.tenant_domain_role_assignments
    DROP CONSTRAINT tenant_domain_role_assignments_role_code_check;

ALTER TABLE public.tenant_domain_role_assignments
    ADD CONSTRAINT tenant_domain_role_assignments_role_code_check
    CHECK (role_code IN (
        'PROCUREMENT_MANAGER',
        'SOURCING_MANAGER',
        'SUPPLIER_QUALITY_MANAGER',
        'PROCUREMENT_OFFICER',
        'PROCUREMENT_APPROVER',
        'WAREHOUSE_MANAGER',
        'WAREHOUSE_RECEIVER',
        'INVENTORY_MANAGER',
        'MATERIAL_CONTROLLER',
        'INVENTORY_OPERATOR',
        'QUALITY_INSPECTOR',
        'QUALITY_MANAGER',
        'QUALITY_HEAD',
        'PROCESS_IMPROVEMENT_MANAGER',
        'ASSIGNED_ACTION_OWNER',
        'INDUSTRIAL_ENGINEER',
        'IE_MANAGER',
        'PRODUCT_ENGINEERING_MANAGER',
        'FACTORY_MANAGER',
        'PRODUCTION_PLANNER',
        'PRODUCTION_MANAGER',
        'PRODUCTION_SUPERVISOR',
        'LINE_SUPERVISOR',
        'FACTORY_OPERATOR',
        'MAINTENANCE_MANAGER',
        'SKILLS_ASSESSOR',
        'TRAINING_MANAGER',
        'HR_MANAGER',
        'SALES_MANAGER',
        'WHOLESALE_MANAGER',
        'RETAIL_MANAGER',
        'STORE_MANAGER',
        'CREDIT_CONTROLLER',
        'CREDIT_MANAGER',
        'FINANCE_MANAGER',
        'FINANCE_DIRECTOR',
        'FINANCIAL_CONTROLLER',
        'CHIEF_ACCOUNTANT',
        'ACCOUNTANT',
        'PAYROLL_MANAGER',
        'HR_DIRECTOR',
        'LEGAL_COUNSEL',
        'DOCUMENT_CONTROLLER',
        'DEPARTMENT_MANAGER',
        'BUSINESS_USER',
        'DOMAIN_APPROVER',
        'DOMAIN_MANAGER',
        'PROCESS_OWNER',
        'ORDER_FULFILMENT_MANAGER',
        'DISTRIBUTION_MANAGER',
        'LOGISTICS_MANAGER',
        'STORE_OPERATOR',
        'ETHIOPIA_COMPLIANCE_OWNER',
        'TAX_REVIEWER',
        'CUSTOMS_REVIEWER',
        'HR_COMPLIANCE',
        'STATUTORY_ACTIVATOR',
        'COMPLIANCE_AUDITOR',
        'REGULATORY_RESEARCHER'
    ));
SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Regulatory domain role rollback requires PostgreSQL.');
        }

        $roleCodes = implode("','", self::REGULATORY_ROLE_CODES);
        $exists = DB::selectOne(
            "SELECT EXISTS (
                SELECT 1
                FROM public.tenant_domain_role_assignments
                WHERE role_code IN ('{$roleCodes}')
            ) AS used",
        );

        if ((bool) ($exists->used ?? false)) {
            throw new RuntimeException('Regulatory role assignments exist; preserve their audited role codes and do not roll back this constraint.');
        }

        DB::unprepared(<<<'SQL'
ALTER TABLE public.tenant_domain_role_assignments
    DROP CONSTRAINT tenant_domain_role_assignments_role_code_check;

ALTER TABLE public.tenant_domain_role_assignments
    ADD CONSTRAINT tenant_domain_role_assignments_role_code_check
    CHECK (role_code IN (
        'PROCUREMENT_MANAGER',
        'SOURCING_MANAGER',
        'SUPPLIER_QUALITY_MANAGER',
        'PROCUREMENT_OFFICER',
        'PROCUREMENT_APPROVER',
        'WAREHOUSE_MANAGER',
        'WAREHOUSE_RECEIVER',
        'INVENTORY_MANAGER',
        'MATERIAL_CONTROLLER',
        'INVENTORY_OPERATOR',
        'QUALITY_INSPECTOR',
        'QUALITY_MANAGER',
        'QUALITY_HEAD',
        'PROCESS_IMPROVEMENT_MANAGER',
        'ASSIGNED_ACTION_OWNER',
        'INDUSTRIAL_ENGINEER',
        'IE_MANAGER',
        'PRODUCT_ENGINEERING_MANAGER',
        'FACTORY_MANAGER',
        'PRODUCTION_PLANNER',
        'PRODUCTION_MANAGER',
        'PRODUCTION_SUPERVISOR',
        'LINE_SUPERVISOR',
        'FACTORY_OPERATOR',
        'MAINTENANCE_MANAGER',
        'SKILLS_ASSESSOR',
        'TRAINING_MANAGER',
        'HR_MANAGER',
        'SALES_MANAGER',
        'WHOLESALE_MANAGER',
        'RETAIL_MANAGER',
        'STORE_MANAGER',
        'CREDIT_CONTROLLER',
        'CREDIT_MANAGER',
        'FINANCE_MANAGER',
        'FINANCE_DIRECTOR',
        'FINANCIAL_CONTROLLER',
        'CHIEF_ACCOUNTANT',
        'ACCOUNTANT',
        'PAYROLL_MANAGER',
        'HR_DIRECTOR',
        'LEGAL_COUNSEL',
        'DOCUMENT_CONTROLLER',
        'DEPARTMENT_MANAGER',
        'BUSINESS_USER',
        'DOMAIN_APPROVER',
        'DOMAIN_MANAGER',
        'PROCESS_OWNER',
        'ORDER_FULFILMENT_MANAGER',
        'DISTRIBUTION_MANAGER',
        'LOGISTICS_MANAGER',
        'STORE_OPERATOR'
    ));
SQL);
    }
};

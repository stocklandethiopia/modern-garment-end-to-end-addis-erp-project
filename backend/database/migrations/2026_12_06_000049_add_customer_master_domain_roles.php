<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Customer master domain-role grants require PostgreSQL.');
        }

        DB::unprepared(<<<'SQL'
ALTER TABLE public.tenant_domain_role_assignments
    DROP CONSTRAINT tenant_domain_role_assignments_role_code_check;

ALTER TABLE public.tenant_domain_role_assignments
    ADD CONSTRAINT tenant_domain_role_assignments_role_code_check
    CHECK (role_code IN (
        'PROCUREMENT_MANAGER','SOURCING_MANAGER','SUPPLIER_QUALITY_MANAGER','PROCUREMENT_OFFICER','PROCUREMENT_APPROVER',
        'WAREHOUSE_MANAGER','WAREHOUSE_RECEIVER','INVENTORY_MANAGER','MATERIAL_CONTROLLER','INVENTORY_OPERATOR',
        'QUALITY_INSPECTOR','QUALITY_MANAGER','QUALITY_HEAD','PROCESS_IMPROVEMENT_MANAGER','ASSIGNED_ACTION_OWNER',
        'INDUSTRIAL_ENGINEER','IE_MANAGER','PRODUCT_ENGINEERING_MANAGER','FACTORY_MANAGER',
        'PRODUCTION_PLANNER','PRODUCTION_MANAGER','PRODUCTION_SUPERVISOR','LINE_SUPERVISOR','FACTORY_OPERATOR',
        'MAINTENANCE_MANAGER','SKILLS_ASSESSOR','TRAINING_MANAGER','HR_MANAGER',
        'SALES_MANAGER','SALES_DIRECTOR','WHOLESALE_MANAGER','RETAIL_MANAGER','STORE_MANAGER','CREDIT_CONTROLLER',
        'CREDIT_MANAGER','FINANCE_MANAGER','FINANCE_DIRECTOR','FINANCIAL_CONTROLLER','CHIEF_ACCOUNTANT','ACCOUNTANT',
        'PAYROLL_MANAGER','HR_DIRECTOR','LEGAL_COUNSEL','DOCUMENT_CONTROLLER','DEPARTMENT_MANAGER',
        'BUSINESS_USER','DOMAIN_APPROVER','DOMAIN_MANAGER','PROCESS_OWNER','ORDER_FULFILMENT_MANAGER',
        'DISTRIBUTION_MANAGER','LOGISTICS_MANAGER','STORE_OPERATOR',
        'CUSTOMER_MASTER_DATA_MANAGER','CUSTOMER_MASTER_DATA_APPROVER'
    ));
SQL);
    }

    public function down(): void
    {
        throw new RuntimeException('Customer master role permissions are part of the approved tenant authorization contract; use a forward corrective migration.');
    }
};

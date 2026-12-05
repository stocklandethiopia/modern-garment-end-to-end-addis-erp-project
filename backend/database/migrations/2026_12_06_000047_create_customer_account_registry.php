<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Tenant customer-account governance requires PostgreSQL Row-Level Security.');
        }

        DB::unprepared(<<<'SQL'
CREATE TABLE public.customer_accounts (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    customer_code varchar(80) NOT NULL,
    account_type varchar(24) NOT NULL
        CHECK (account_type IN ('BUSINESS', 'INDIVIDUAL', 'RESELLER', 'MARKETPLACE', 'GOVERNMENT', 'INTERNAL', 'OTHER')),
    legal_name varchar(255) NOT NULL,
    display_name varchar(255) NOT NULL,
    external_reference varchar(160),
    tax_identifier varchar(100),
    country_code char(2),
    default_currency char(3),
    status varchar(20) NOT NULL DEFAULT 'DRAFT'
        CHECK (status IN ('DRAFT', 'ACTIVE', 'SUSPENDED', 'CLOSED')),
    credit_status varchar(20) NOT NULL DEFAULT 'NOT_REVIEWED'
        CHECK (credit_status IN ('NOT_REVIEWED', 'CLEAR', 'HELD', 'BLOCKED')),
    credit_limit numeric(18,2) CHECK (credit_limit IS NULL OR credit_limit >= 0),
    credit_currency char(3),
    payment_terms_code varchar(80),
    delivery_terms_code varchar(80),
    data_classification varchar(20) NOT NULL DEFAULT 'CONFIDENTIAL'
        CHECK (data_classification IN ('INTERNAL', 'CONFIDENTIAL', 'RESTRICTED')),
    created_by uuid REFERENCES public.users(id) ON DELETE RESTRICT,
    activated_by uuid REFERENCES public.users(id) ON DELETE RESTRICT,
    activated_at timestamptz,
    closed_by uuid REFERENCES public.users(id) ON DELETE RESTRICT,
    closed_at timestamptz,
    closure_reason text,
    created_at timestamptz NOT NULL,
    updated_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, customer_code),
    CHECK ((status <> 'ACTIVE') OR (activated_by IS NOT NULL AND activated_at IS NOT NULL)),
    CHECK ((status <> 'CLOSED') OR (closed_by IS NOT NULL AND closed_at IS NOT NULL AND closure_reason IS NOT NULL))
);

CREATE INDEX customer_accounts_status_idx
    ON public.customer_accounts (tenant_id, status, account_type, display_name);

CREATE INDEX customer_accounts_external_reference_idx
    ON public.customer_accounts (tenant_id, external_reference)
    WHERE external_reference IS NOT NULL;

CREATE TABLE public.customer_account_contacts (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    customer_account_id uuid NOT NULL,
    contact_code varchar(80) NOT NULL,
    contact_type varchar(24) NOT NULL
        CHECK (contact_type IN ('GENERAL', 'BUYER', 'ACCOUNTS_PAYABLE', 'LOGISTICS', 'QUALITY', 'MANAGEMENT', 'OTHER')),
    contact_name varchar(180) NOT NULL,
    job_title varchar(120),
    email varchar(254),
    phone_e164 varchar(24),
    preferred_language varchar(12),
    is_primary boolean NOT NULL DEFAULT false,
    status varchar(20) NOT NULL DEFAULT 'ACTIVE'
        CHECK (status IN ('ACTIVE', 'INACTIVE', 'DO_NOT_CONTACT')),
    created_by uuid REFERENCES public.users(id) ON DELETE RESTRICT,
    created_at timestamptz NOT NULL,
    updated_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, customer_account_id, contact_code),
    FOREIGN KEY (tenant_id, customer_account_id)
        REFERENCES public.customer_accounts(tenant_id, id) ON DELETE RESTRICT,
    CHECK (email IS NOT NULL OR phone_e164 IS NOT NULL)
);

CREATE INDEX customer_account_contacts_account_idx
    ON public.customer_account_contacts (tenant_id, customer_account_id, status, contact_type);

CREATE UNIQUE INDEX customer_account_contacts_primary_type_idx
    ON public.customer_account_contacts (tenant_id, customer_account_id, contact_type)
    WHERE is_primary = true AND status = 'ACTIVE';

CREATE TABLE public.customer_account_addresses (
    id uuid PRIMARY KEY,
    tenant_id uuid NOT NULL REFERENCES public.tenants(id) ON DELETE RESTRICT,
    customer_account_id uuid NOT NULL,
    address_code varchar(80) NOT NULL,
    address_type varchar(24) NOT NULL
        CHECK (address_type IN ('REGISTERED', 'BILL_TO', 'SHIP_TO', 'RETURNS', 'OTHER')),
    address_name varchar(180),
    address_line1 varchar(255) NOT NULL,
    address_line2 varchar(255),
    city varchar(120) NOT NULL,
    region varchar(120),
    postal_code varchar(40),
    country_code char(2) NOT NULL,
    is_default boolean NOT NULL DEFAULT false,
    status varchar(20) NOT NULL DEFAULT 'ACTIVE'
        CHECK (status IN ('ACTIVE', 'INACTIVE', 'PENDING_VERIFICATION')),
    created_by uuid REFERENCES public.users(id) ON DELETE RESTRICT,
    created_at timestamptz NOT NULL,
    updated_at timestamptz NOT NULL,
    UNIQUE (tenant_id, id),
    UNIQUE (tenant_id, customer_account_id, address_code),
    FOREIGN KEY (tenant_id, customer_account_id)
        REFERENCES public.customer_accounts(tenant_id, id) ON DELETE RESTRICT
);

CREATE INDEX customer_account_addresses_account_idx
    ON public.customer_account_addresses (tenant_id, customer_account_id, status, address_type);

CREATE UNIQUE INDEX customer_account_addresses_default_type_idx
    ON public.customer_account_addresses (tenant_id, customer_account_id, address_type)
    WHERE is_default = true AND status = 'ACTIVE';

ALTER TABLE public.customer_orders
    ADD COLUMN customer_account_id uuid;

-- Preserve existing order history by creating tenant-local legacy accounts.
-- The composite identity deliberately includes both the source reference and
-- normalized snapshot name so distinct parties are never merged on a reference alone.
WITH legacy_accounts AS (
    SELECT
        order_row.tenant_id,
        NULLIF(btrim(order_row.customer_reference), '') AS external_reference,
        lower(regexp_replace(btrim(order_row.customer_name_snapshot), '\\s+', ' ', 'g')) AS normalized_name,
        min(btrim(order_row.customer_name_snapshot)) AS display_name,
        min(order_row.created_by::text)::uuid AS created_by,
        min(order_row.created_at) AS created_at,
        max(order_row.updated_at) AS updated_at
    FROM public.customer_orders order_row
    GROUP BY
        order_row.tenant_id,
        NULLIF(btrim(order_row.customer_reference), ''),
        lower(regexp_replace(btrim(order_row.customer_name_snapshot), '\\s+', ' ', 'g'))
)
INSERT INTO public.customer_accounts (
    id, tenant_id, customer_code, account_type, legal_name, display_name,
    external_reference, status, credit_status, data_classification,
    created_by, activated_by, activated_at, created_at, updated_at
)
SELECT
    gen_random_uuid(),
    legacy.tenant_id,
    'LEGACY-' || upper(substr(md5(
        legacy.tenant_id::text || '|' ||
        coalesce(legacy.external_reference, '') || '|' ||
        legacy.normalized_name
    ), 1, 20)),
    'OTHER',
    legacy.display_name,
    legacy.display_name,
    legacy.external_reference,
    'ACTIVE',
    'NOT_REVIEWED',
    'CONFIDENTIAL',
    legacy.created_by,
    legacy.created_by,
    legacy.created_at,
    legacy.created_at,
    legacy.updated_at
FROM legacy_accounts legacy
ON CONFLICT (tenant_id, customer_code) DO NOTHING;

UPDATE public.customer_orders order_row
   SET customer_account_id = account.id
  FROM public.customer_accounts account
 WHERE account.tenant_id = order_row.tenant_id
   AND account.customer_code = 'LEGACY-' || upper(substr(md5(
       order_row.tenant_id::text || '|' ||
       coalesce(NULLIF(btrim(order_row.customer_reference), ''), '') || '|' ||
       lower(regexp_replace(btrim(order_row.customer_name_snapshot), '\\s+', ' ', 'g'))
   ), 1, 20));

ALTER TABLE public.customer_orders
    ALTER COLUMN customer_account_id SET NOT NULL,
    ADD CONSTRAINT customer_orders_account_fk
        FOREIGN KEY (tenant_id, customer_account_id)
        REFERENCES public.customer_accounts(tenant_id, id) ON DELETE RESTRICT;

CREATE INDEX customer_orders_account_idx
    ON public.customer_orders (tenant_id, customer_account_id, ordered_at DESC);

DO $$
DECLARE
    target_table text;
BEGIN
    FOREACH target_table IN ARRAY ARRAY[
        'customer_accounts',
        'customer_account_contacts',
        'customer_account_addresses'
    ] LOOP
        EXECUTE format('ALTER TABLE public.%I ENABLE ROW LEVEL SECURITY', target_table);
        EXECUTE format('ALTER TABLE public.%I FORCE ROW LEVEL SECURITY', target_table);
        EXECUTE format(
            'CREATE POLICY tenant_isolation ON public.%I USING (tenant_id = NULLIF(current_setting(''app.current_tenant_id'', true), '''')::uuid) WITH CHECK (tenant_id = NULLIF(current_setting(''app.current_tenant_id'', true), '''')::uuid)',
            target_table
        );
        EXECUTE format('REVOKE ALL ON TABLE public.%I FROM PUBLIC, app_runtime', target_table);
    END LOOP;
END $$;

GRANT SELECT, INSERT, UPDATE ON public.customer_accounts,
    public.customer_account_contacts, public.customer_account_addresses TO app_runtime;
SQL);
    }

    public function down(): void
    {
        throw new RuntimeException('Customer-account isolation migration is forward-only; preserve customer and order identity history.');
    }
};

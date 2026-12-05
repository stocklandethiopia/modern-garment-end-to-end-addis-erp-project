<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Customer-scoped tenant resource permissions require PostgreSQL.');
        }

        DB::unprepared(<<<'SQL'
ALTER TABLE public.tenant_access_scopes
    DROP CONSTRAINT tenant_access_scopes_type_chk,
    DROP CONSTRAINT tenant_access_scopes_identity_chk;

ALTER TABLE public.tenant_access_scopes
    ADD CONSTRAINT tenant_access_scopes_type_chk
        CHECK (scope_type IN ('BRAND', 'SITE', 'MARKET', 'ENTITY', 'DEPARTMENT', 'WAREHOUSE', 'CHANNEL', 'CUSTOMER')),
    ADD CONSTRAINT tenant_access_scopes_identity_chk
        CHECK (
            (scope_type IN ('BRAND', 'SITE', 'ENTITY', 'DEPARTMENT', 'WAREHOUSE', 'CUSTOMER')
                AND scope_id IS NOT NULL AND scope_code IS NULL)
            OR
            (scope_type IN ('MARKET', 'CHANNEL')
                AND scope_id IS NULL AND scope_code IS NOT NULL AND LENGTH(TRIM(scope_code)) > 0)
        );

CREATE OR REPLACE FUNCTION public.grant_tenant_access_scope(
    target_user_id uuid,
    requested_scope_type text,
    requested_scope_id uuid,
    requested_scope_code text,
    requested_permission text,
    requested_valid_from date,
    requested_valid_to date,
    grant_reason text
)
RETURNS SETOF public.tenant_access_scopes
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $$
DECLARE
    v_actor_id uuid := NULLIF(current_setting('app.current_user_id', true), '')::uuid;
    v_tenant_id uuid := NULLIF(current_setting('app.current_tenant_id', true), '')::uuid;
    actor_role text;
    target_role text;
    normalized_type text := upper(btrim(requested_scope_type));
    normalized_permission text := upper(btrim(requested_permission));
    normalized_code text := NULLIF(upper(btrim(requested_scope_code)), '');
    normalized_reason text := btrim(grant_reason);
    effective_from date := COALESCE(requested_valid_from, CURRENT_DATE);
    effective_to date := requested_valid_to;
    new_grant public.tenant_access_scopes%ROWTYPE;
    event_time timestamptz := clock_timestamp();
BEGIN
    IF v_actor_id IS NULL OR v_tenant_id IS NULL THEN
        RAISE EXCEPTION 'Authenticated tenant and actor context is required.'
            USING ERRCODE = '42501';
    END IF;

    IF target_user_id IS NULL OR target_user_id = v_actor_id THEN
        RAISE EXCEPTION 'A tenant administrator cannot grant scoped access to their own identity.'
            USING ERRCODE = '42501';
    END IF;

    IF normalized_type IS NULL OR normalized_type NOT IN ('BRAND', 'SITE', 'MARKET', 'ENTITY', 'DEPARTMENT', 'WAREHOUSE', 'CHANNEL', 'CUSTOMER') THEN
        RAISE EXCEPTION 'Unsupported tenant access scope type.'
            USING ERRCODE = '22023';
    END IF;

    IF normalized_permission IS NULL OR normalized_permission NOT IN ('READ', 'CREATE', 'APPROVE', 'MANAGE') THEN
        RAISE EXCEPTION 'Unsupported tenant access permission.'
            USING ERRCODE = '22023';
    END IF;

    IF normalized_reason IS NULL OR char_length(normalized_reason) < 10
       OR char_length(normalized_reason) > 500 THEN
        RAISE EXCEPTION 'Access-scope grant reason must contain 10 to 500 characters.'
            USING ERRCODE = '22023';
    END IF;

    IF effective_to IS NOT NULL AND effective_to < effective_from THEN
        RAISE EXCEPTION 'Access-scope validity dates are invalid.'
            USING ERRCODE = '22023';
    END IF;

    PERFORM 1 FROM public.tenants
     WHERE id = v_tenant_id AND status = 'ACTIVE';
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Active tenant context is required.'
            USING ERRCODE = '42501';
    END IF;

    SELECT membership.membership_role
      INTO actor_role
      FROM public.tenant_memberships membership
      JOIN public.users actor ON actor.id = membership.user_id
     WHERE membership.tenant_id = v_tenant_id
       AND membership.user_id = v_actor_id
       AND membership.status = 'ACTIVE'
       AND actor.status = 'ACTIVE'
     FOR UPDATE OF membership;

    IF NOT FOUND OR actor_role NOT IN ('OWNER', 'ADMIN') THEN
        RAISE EXCEPTION 'Tenant owner or administrator permission is required.'
            USING ERRCODE = '42501';
    END IF;

    SELECT membership.membership_role
      INTO target_role
      FROM public.tenant_memberships membership
      JOIN public.users target ON target.id = membership.user_id
     WHERE membership.tenant_id = v_tenant_id
       AND membership.user_id = target_user_id
       AND membership.status = 'ACTIVE'
       AND target.status = 'ACTIVE'
     FOR UPDATE OF membership;

    IF NOT FOUND OR target_role NOT IN ('MEMBER', 'ADMIN') THEN
        RAISE EXCEPTION 'An active tenant member or administrator is required; owners are not scope targets.'
            USING ERRCODE = '42501';
    END IF;

    IF normalized_type = 'BRAND' THEN
        normalized_code := NULL;
        IF requested_scope_id IS NULL OR NOT EXISTS (
               SELECT 1 FROM public.brands
                WHERE tenant_id = v_tenant_id
                  AND id = requested_scope_id
           ) THEN
            RAISE EXCEPTION 'Brand scope target must exist in this tenant.'
                USING ERRCODE = '22023';
        END IF;
    ELSIF normalized_type = 'SITE' THEN
        normalized_code := NULL;
        IF requested_scope_id IS NULL OR NOT EXISTS (
               SELECT 1 FROM public.business_sites WHERE tenant_id = v_tenant_id AND id = requested_scope_id
           ) THEN
            RAISE EXCEPTION 'Site scope target must exist in this tenant.' USING ERRCODE = '22023';
        END IF;
    ELSIF normalized_type = 'ENTITY' THEN
        normalized_code := NULL;
        IF requested_scope_id IS NULL OR NOT EXISTS (
               SELECT 1 FROM public.legal_entities WHERE tenant_id = v_tenant_id AND id = requested_scope_id
           ) THEN
            RAISE EXCEPTION 'Legal entity scope target must exist in this tenant.' USING ERRCODE = '22023';
        END IF;
    ELSIF normalized_type = 'DEPARTMENT' THEN
        normalized_code := NULL;
        IF requested_scope_id IS NULL OR NOT EXISTS (
               SELECT 1 FROM public.org_units
                WHERE tenant_id = v_tenant_id AND id = requested_scope_id
                  AND unit_type = 'DEPARTMENT' AND status = 'ACTIVE'
           ) THEN
            RAISE EXCEPTION 'Department scope target must be active and tenant-owned.' USING ERRCODE = '22023';
        END IF;
    ELSIF normalized_type = 'WAREHOUSE' THEN
        normalized_code := NULL;
        IF requested_scope_id IS NULL OR NOT EXISTS (
               SELECT 1 FROM public.inventory_locations
                WHERE tenant_id = v_tenant_id AND id = requested_scope_id
                  AND allow_stock = true AND status = 'ACTIVE'
           ) THEN
            RAISE EXCEPTION 'Warehouse scope target must be an active stock-holding tenant location.' USING ERRCODE = '22023';
        END IF;
    ELSIF normalized_type = 'CUSTOMER' THEN
        normalized_code := NULL;
        IF requested_scope_id IS NULL OR NOT EXISTS (
               SELECT 1 FROM public.customer_accounts
                WHERE tenant_id = v_tenant_id
                  AND id = requested_scope_id
                  AND status = 'ACTIVE'
           ) THEN
            RAISE EXCEPTION 'Customer scope target must be an active account owned by this tenant.'
                USING ERRCODE = '22023';
        END IF;
    ELSE
        IF requested_scope_id IS NOT NULL OR normalized_code IS NULL OR char_length(normalized_code) > 160 THEN
            RAISE EXCEPTION 'Market/channel scope requires a code and no scope ID.' USING ERRCODE = '22023';
        END IF;
        IF normalized_type = 'CHANNEL' AND normalized_code NOT IN (
            'WHOLESALE', 'RETAIL', 'RESELLER', 'D2C', 'MARKETPLACE', 'EXPORT', 'INTERNAL_TRANSFER'
        ) THEN
            RAISE EXCEPTION 'Channel scope code is not an enabled order channel.' USING ERRCODE = '22023';
        END IF;
    END IF;

    PERFORM pg_advisory_xact_lock(
        hashtextextended(
            v_tenant_id::text || ':access-grant:' || target_user_id::text || ':' ||
            normalized_type || ':' || COALESCE(requested_scope_id::text, normalized_code) || ':' ||
            normalized_permission,
            0
        )
    );

    IF EXISTS (
        SELECT 1
          FROM public.tenant_access_scopes existing
         WHERE existing.tenant_id = v_tenant_id
           AND existing.user_id = target_user_id
           AND existing.scope_type = normalized_type
           AND existing.scope_id IS NOT DISTINCT FROM requested_scope_id
           AND existing.scope_code IS NOT DISTINCT FROM normalized_code
           AND existing.permission_code = normalized_permission
           AND existing.status = 'ACTIVE'
           AND (effective_to IS NULL OR existing.valid_from <= effective_to)
           AND (existing.valid_to IS NULL OR existing.valid_to >= effective_from)
    ) THEN
        RAISE EXCEPTION 'An overlapping active access grant already exists for this member, scope and permission.'
            USING ERRCODE = '22023';
    END IF;

    INSERT INTO public.tenant_access_scopes (
        id, tenant_id, user_id, scope_type, scope_id, scope_code,
        permission_code, valid_from, valid_to, status, grant_reason,
        granted_by, revoked_by, revoked_at, revocation_reason,
        created_at, updated_at
    ) VALUES (
        gen_random_uuid(), v_tenant_id, target_user_id, normalized_type,
        requested_scope_id, normalized_code, normalized_permission,
        effective_from, effective_to, 'ACTIVE', normalized_reason,
        v_actor_id, NULL, NULL, NULL, event_time, event_time
    )
    RETURNING * INTO new_grant;

    INSERT INTO public.audit_events (
        id, tenant_id, actor_user_id, action, object_type, object_id,
        scope, reason, correlation_id, occurred_at, created_at, updated_at
    ) VALUES (
        gen_random_uuid(), v_tenant_id, v_actor_id,
        'TENANT_ACCESS_SCOPE_GRANTED', 'ACCESS_SCOPE', new_grant.id,
        jsonb_build_object(
            'user_id', target_user_id,
            'scope_type', normalized_type,
            'scope_id', requested_scope_id,
            'scope_code', normalized_code,
            'permission_code', normalized_permission,
            'valid_from', effective_from,
            'valid_to', effective_to
        ),
        normalized_reason, gen_random_uuid(), event_time, event_time, event_time
    );

    RETURN NEXT new_grant;
END;
$$;

REVOKE ALL ON FUNCTION public.grant_tenant_access_scope(uuid, text, uuid, text, text, date, date, text) FROM PUBLIC, app_runtime;
GRANT EXECUTE ON FUNCTION public.grant_tenant_access_scope(uuid, text, uuid, text, text, date, date, text) TO app_control;
SQL);
    }

    public function down(): void
    {
        throw new RuntimeException('Security migration 000042 is forward-only; do not remove customer resource scope enforcement.');
    }
};

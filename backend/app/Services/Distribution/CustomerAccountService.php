<?php

declare(strict_types=1);

namespace App\Services\Distribution;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerAccountService
{
    public function createDraft(string $tenantId, string $actorId, array $data): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $data): object {
            $id = (string) Str::uuid();
            $now = now();

            DB::table('customer_accounts')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'customer_code' => strtoupper(trim($data['customer_code'])),
                'account_type' => strtoupper($data['account_type']),
                'legal_name' => trim($data['legal_name']),
                'display_name' => trim($data['display_name']),
                'external_reference' => isset($data['external_reference']) ? trim($data['external_reference']) : null,
                'tax_identifier' => isset($data['tax_identifier']) ? trim($data['tax_identifier']) : null,
                'country_code' => strtoupper($data['country_code']),
                'default_currency' => isset($data['default_currency']) ? strtoupper($data['default_currency']) : null,
                'status' => 'DRAFT',
                'credit_status' => 'NOT_REVIEWED',
                'credit_limit' => $data['credit_limit'] ?? null,
                'credit_currency' => isset($data['credit_currency']) ? strtoupper($data['credit_currency']) : null,
                'payment_terms_code' => $data['payment_terms_code'] ?? null,
                'delivery_terms_code' => $data['delivery_terms_code'] ?? null,
                'data_classification' => 'CONFIDENTIAL',
                'created_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->audit($tenantId, $actorId, 'CUSTOMER_ACCOUNT_DRAFT_CREATED', 'CUSTOMER_ACCOUNT', $id, [
                'customer_code' => strtoupper(trim($data['customer_code'])),
                'account_type' => strtoupper($data['account_type']),
            ], 'Tenant customer master created in DRAFT state pending onboarding evidence.');

            return $this->find($tenantId, $id);
        }, 3);
    }

    public function addContact(string $tenantId, string $actorId, string $customerAccountId, array $data): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $customerAccountId, $data): object {
            $account = $this->lockAccount($tenantId, $customerAccountId);
            if (in_array($account->status, ['CLOSED', 'SUSPENDED'], true)) {
                throw ValidationException::withMessages(['customer_account_id' => 'Contacts cannot be added to a suspended or closed customer account.']);
            }

            $id = (string) Str::uuid();
            $now = now();
            DB::table('customer_account_contacts')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'customer_account_id' => $customerAccountId,
                'contact_code' => strtoupper(trim($data['contact_code'])),
                'contact_type' => strtoupper($data['contact_type']),
                'contact_name' => trim($data['contact_name']),
                'job_title' => isset($data['job_title']) ? trim($data['job_title']) : null,
                'email' => isset($data['email']) ? mb_strtolower(trim($data['email'])) : null,
                'phone_e164' => isset($data['phone_e164']) ? trim($data['phone_e164']) : null,
                'preferred_language' => $data['preferred_language'] ?? null,
                'is_primary' => (bool) ($data['is_primary'] ?? false),
                'status' => 'ACTIVE',
                'created_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->audit($tenantId, $actorId, 'CUSTOMER_ACCOUNT_CONTACT_ADDED', 'CUSTOMER_ACCOUNT_CONTACT', $id, [
                'customer_account_id' => $customerAccountId,
                'contact_type' => strtoupper($data['contact_type']),
                'is_primary' => (bool) ($data['is_primary'] ?? false),
            ], 'Customer contact details were added under the tenant-owned customer account.');

            return DB::table('customer_account_contacts')
                ->where('tenant_id', $tenantId)
                ->where('id', $id)
                ->first();
        }, 3);
    }

    public function addAddress(string $tenantId, string $actorId, string $customerAccountId, array $data): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $customerAccountId, $data): object {
            $account = $this->lockAccount($tenantId, $customerAccountId);
            if (in_array($account->status, ['CLOSED', 'SUSPENDED'], true)) {
                throw ValidationException::withMessages(['customer_account_id' => 'Addresses cannot be added to a suspended or closed customer account.']);
            }

            $id = (string) Str::uuid();
            $now = now();
            DB::table('customer_account_addresses')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'customer_account_id' => $customerAccountId,
                'address_code' => strtoupper(trim($data['address_code'])),
                'address_type' => strtoupper($data['address_type']),
                'address_name' => isset($data['address_name']) ? trim($data['address_name']) : null,
                'address_line1' => trim($data['address_line1']),
                'address_line2' => isset($data['address_line2']) ? trim($data['address_line2']) : null,
                'city' => trim($data['city']),
                'region' => isset($data['region']) ? trim($data['region']) : null,
                'postal_code' => isset($data['postal_code']) ? trim($data['postal_code']) : null,
                'country_code' => strtoupper($data['country_code']),
                'is_default' => (bool) ($data['is_default'] ?? false),
                'status' => 'ACTIVE',
                'created_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->audit($tenantId, $actorId, 'CUSTOMER_ACCOUNT_ADDRESS_ADDED', 'CUSTOMER_ACCOUNT_ADDRESS', $id, [
                'customer_account_id' => $customerAccountId,
                'address_type' => strtoupper($data['address_type']),
                'is_default' => (bool) ($data['is_default'] ?? false),
                'country_code' => strtoupper($data['country_code']),
            ], 'Customer address was added under the tenant-owned customer account.');

            return DB::table('customer_account_addresses')
                ->where('tenant_id', $tenantId)
                ->where('id', $id)
                ->first();
        }, 3);
    }

    public function activate(string $tenantId, string $actorId, string $customerAccountId, string $reason): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $customerAccountId, $reason): object {
            $account = $this->lockAccount($tenantId, $customerAccountId);
            if (! in_array($account->status, ['DRAFT', 'SUSPENDED'], true)) {
                throw ValidationException::withMessages(['status' => 'Only a DRAFT or SUSPENDED customer account can be activated.']);
            }

            $hasPrimaryContact = DB::table('customer_account_contacts')
                ->where('tenant_id', $tenantId)
                ->where('customer_account_id', $customerAccountId)
                ->where('status', 'ACTIVE')
                ->where('is_primary', true)
                ->exists();

            $hasBillingOrRegisteredAddress = DB::table('customer_account_addresses')
                ->where('tenant_id', $tenantId)
                ->where('customer_account_id', $customerAccountId)
                ->where('status', 'ACTIVE')
                ->where('is_default', true)
                ->whereIn('address_type', ['BILL_TO', 'REGISTERED'])
                ->exists();

            if (! $hasPrimaryContact || ! $hasBillingOrRegisteredAddress) {
                throw ValidationException::withMessages([
                    'onboarding_evidence' => 'Activation requires an active primary contact and a default BILL_TO or REGISTERED address.',
                ]);
            }

            $now = now();
            DB::table('customer_accounts')->where('tenant_id', $tenantId)->where('id', $customerAccountId)->update([
                'status' => 'ACTIVE',
                'activated_by' => $actorId,
                'activated_at' => $now,
                'updated_at' => $now,
            ]);

            $this->audit($tenantId, $actorId, 'CUSTOMER_ACCOUNT_ACTIVATED', 'CUSTOMER_ACCOUNT', $customerAccountId, [
                'previous_status' => $account->status,
                'status' => 'ACTIVE',
            ], $reason);

            return $this->find($tenantId, $customerAccountId);
        }, 3);
    }

    public function changeStatus(string $tenantId, string $actorId, string $customerAccountId, string $status, string $reason): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $customerAccountId, $status, $reason): object {
            $account = $this->lockAccount($tenantId, $customerAccountId);
            $target = strtoupper(trim($status));
            if (! in_array($target, ['SUSPENDED', 'CLOSED'], true) || $account->status !== 'ACTIVE') {
                throw ValidationException::withMessages(['status' => 'Only an ACTIVE customer account may be suspended or closed.']);
            }

            if ($target === 'CLOSED') {
                $openOrders = DB::table('customer_orders')
                    ->where('tenant_id', $tenantId)
                    ->where('customer_account_id', $customerAccountId)
                    ->whereIn('status', ['DRAFT', 'CONFIRMED', 'ALLOCATED', 'PART_FULFILLED', 'ON_HOLD'])
                    ->exists();

                if ($openOrders) {
                    throw ValidationException::withMessages(['status' => 'A customer account with open orders cannot be closed.']);
                }
            }

            $now = now();
            $changes = ['status' => $target, 'updated_at' => $now];
            if ($target === 'CLOSED') {
                $changes += ['closed_by' => $actorId, 'closed_at' => $now, 'closure_reason' => $reason];
            }
            DB::table('customer_accounts')->where('tenant_id', $tenantId)->where('id', $customerAccountId)->update($changes);

            $this->audit($tenantId, $actorId, 'CUSTOMER_ACCOUNT_STATUS_CHANGED', 'CUSTOMER_ACCOUNT', $customerAccountId, [
                'previous_status' => $account->status,
                'status' => $target,
            ], $reason);

            return $this->find($tenantId, $customerAccountId);
        }, 3);
    }

    public function find(string $tenantId, string $customerAccountId): object
    {
        $account = DB::table('customer_accounts')
            ->where('tenant_id', $tenantId)
            ->where('id', $customerAccountId)
            ->first();

        abort_if($account === null, 404, 'Customer account not found.');

        return $account;
    }

    public function detail(string $tenantId, string $customerAccountId): array
    {
        $account = $this->find($tenantId, $customerAccountId);

        return [
            'account' => $account,
            'contacts' => DB::table('customer_account_contacts')
                ->where('tenant_id', $tenantId)
                ->where('customer_account_id', $customerAccountId)
                ->orderByDesc('is_primary')
                ->orderBy('contact_name')
                ->get(),
            'addresses' => DB::table('customer_account_addresses')
                ->where('tenant_id', $tenantId)
                ->where('customer_account_id', $customerAccountId)
                ->orderBy('address_type')
                ->orderByDesc('is_default')
                ->get(),
        ];
    }

    private function lockAccount(string $tenantId, string $customerAccountId): object
    {
        $account = DB::table('customer_accounts')
            ->where('tenant_id', $tenantId)
            ->where('id', $customerAccountId)
            ->lockForUpdate()
            ->first();

        abort_if($account === null, 404, 'Customer account not found.');

        return $account;
    }

    private function audit(string $tenantId, string $actorId, string $action, string $objectType, string $objectId, array $scope, string $reason): void
    {
        DB::table('audit_events')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'actor_user_id' => $actorId,
            'action' => $action,
            'object_type' => $objectType,
            'object_id' => $objectId,
            'scope' => json_encode($scope, JSON_THROW_ON_ERROR),
            'reason' => trim($reason),
            'correlation_id' => (string) Str::uuid(),
            'occurred_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

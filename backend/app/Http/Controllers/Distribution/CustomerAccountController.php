<?php

declare(strict_types=1);

namespace App\Http\Controllers\Distribution;

use App\Http\Controllers\Controller;
use App\Services\Distribution\CustomerAccountService;
use App\Services\ScopedAccessService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CustomerAccountController extends Controller
{
    public function index(Request $request, TenantContext $tenant, ScopedAccessService $scopes): JsonResponse
    {
        $tenantId = $tenant->tenantId();
        $actorId = (string) $request->user()->getAuthIdentifier();

        $accounts = $scopes->filterCustomerReadScope(
            DB::table('customer_accounts')->where('tenant_id', $tenantId),
            $tenantId,
            $actorId,
            'customer_accounts.id',
        )
            ->orderBy('display_name')
            ->paginate(50);

        return response()->json($accounts);
    }

    public function store(
        Request $request,
        TenantContext $tenant,
        ScopedAccessService $scopes,
        CustomerAccountService $customers,
    ): JsonResponse {
        Gate::authorize('commerce.manage-customer-accounts');
        $tenantId = $tenant->tenantId();
        $actorId = (string) $request->user()->getAuthIdentifier();
        $scopes->assertTenantWideMode($tenantId, $actorId, 'customer-account master creation');

        $data = $request->validate([
            'customer_code' => [
                'required', 'string', 'max:80', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]{1,79}$/D',
                Rule::unique('customer_accounts', 'customer_code')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'account_type' => ['required', 'in:BUSINESS,INDIVIDUAL,RESELLER,MARKETPLACE,GOVERNMENT,INTERNAL,OTHER'],
            'legal_name' => ['required', 'string', 'max:255'],
            'display_name' => ['required', 'string', 'max:255'],
            'external_reference' => ['nullable', 'string', 'max:160'],
            'tax_identifier' => ['nullable', 'string', 'max:100'],
            'country_code' => ['required', 'string', 'size:2', 'alpha:ascii', 'uppercase'],
            'default_currency' => ['nullable', 'string', 'size:3', 'alpha:upper'],
            'credit_limit' => ['nullable', 'numeric', 'gte:0'],
            'credit_currency' => ['required_with:credit_limit', 'nullable', 'string', 'size:3', 'alpha:upper'],
            'payment_terms_code' => ['nullable', 'string', 'max:80'],
            'delivery_terms_code' => ['nullable', 'string', 'max:80'],
        ]);

        return response()->json(['data' => $customers->createDraft($tenantId, $actorId, $data)], 201);
    }

    public function show(
        string $customerAccountId,
        Request $request,
        TenantContext $tenant,
        ScopedAccessService $scopes,
        CustomerAccountService $customers,
    ): JsonResponse {
        $tenantId = $tenant->tenantId();
        $actorId = (string) $request->user()->getAuthIdentifier();
        $customers->find($tenantId, $customerAccountId);
        $scopes->assertCustomer($tenantId, $actorId, $customerAccountId, 'READ');

        return response()->json(['data' => $customers->detail($tenantId, $customerAccountId)]);
    }

    public function addContact(
        string $customerAccountId,
        Request $request,
        TenantContext $tenant,
        ScopedAccessService $scopes,
        CustomerAccountService $customers,
    ): JsonResponse {
        Gate::authorize('commerce.manage-customer-account-details');
        $tenantId = $tenant->tenantId();
        $actorId = (string) $request->user()->getAuthIdentifier();
        $customers->find($tenantId, $customerAccountId);
        $scopes->assertCustomer($tenantId, $actorId, $customerAccountId, 'CREATE');

        $data = $request->validate([
            'contact_code' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]{1,79}$/D'],
            'contact_type' => ['required', 'in:GENERAL,BUYER,ACCOUNTS_PAYABLE,LOGISTICS,QUALITY,MANAGEMENT,OTHER'],
            'contact_name' => ['required', 'string', 'max:180'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:254', 'required_without:phone_e164'],
            'phone_e164' => ['nullable', 'string', 'regex:/^\+[1-9][0-9]{7,14}$/D', 'required_without:email'],
            'preferred_language' => ['nullable', 'string', 'max:12'],
            'is_primary' => ['sometimes', 'boolean'],
        ]);

        return response()->json(['data' => $customers->addContact($tenantId, $actorId, $customerAccountId, $data)], 201);
    }

    public function addAddress(
        string $customerAccountId,
        Request $request,
        TenantContext $tenant,
        ScopedAccessService $scopes,
        CustomerAccountService $customers,
    ): JsonResponse {
        Gate::authorize('commerce.manage-customer-account-details');
        $tenantId = $tenant->tenantId();
        $actorId = (string) $request->user()->getAuthIdentifier();
        $customers->find($tenantId, $customerAccountId);
        $scopes->assertCustomer($tenantId, $actorId, $customerAccountId, 'CREATE');

        $data = $request->validate([
            'address_code' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]{1,79}$/D'],
            'address_type' => ['required', 'in:REGISTERED,BILL_TO,SHIP_TO,RETURNS,OTHER'],
            'address_name' => ['nullable', 'string', 'max:180'],
            'address_line1' => ['required', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'region' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:40'],
            'country_code' => ['required', 'string', 'size:2', 'alpha:ascii', 'uppercase'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        return response()->json(['data' => $customers->addAddress($tenantId, $actorId, $customerAccountId, $data)], 201);
    }

    public function activate(
        string $customerAccountId,
        Request $request,
        TenantContext $tenant,
        ScopedAccessService $scopes,
        CustomerAccountService $customers,
    ): JsonResponse {
        Gate::authorize('commerce.approve-customer-accounts');
        $tenantId = $tenant->tenantId();
        $actorId = (string) $request->user()->getAuthIdentifier();
        $customers->find($tenantId, $customerAccountId);
        $scopes->assertCustomer($tenantId, $actorId, $customerAccountId, 'APPROVE');
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:2000']]);

        return response()->json(['data' => $customers->activate($tenantId, $actorId, $customerAccountId, $data['reason'])]);
    }

    public function changeStatus(
        string $customerAccountId,
        Request $request,
        TenantContext $tenant,
        ScopedAccessService $scopes,
        CustomerAccountService $customers,
    ): JsonResponse {
        Gate::authorize('commerce.approve-customer-accounts');
        $tenantId = $tenant->tenantId();
        $actorId = (string) $request->user()->getAuthIdentifier();
        $customers->find($tenantId, $customerAccountId);
        $scopes->assertCustomer($tenantId, $actorId, $customerAccountId, 'APPROVE');
        $data = $request->validate([
            'status' => ['required', 'in:SUSPENDED,CLOSED'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        return response()->json(['data' => $customers->changeStatus(
            $tenantId,
            $actorId,
            $customerAccountId,
            $data['status'],
            $data['reason'],
        )]);
    }
}

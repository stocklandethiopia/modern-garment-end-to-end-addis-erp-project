<?php

namespace App\Http\Controllers\Distribution;

use App\Http\Controllers\Controller;
use App\Services\Distribution\FinishedGoodsService;
use App\Services\ScopedAccessService;
use App\Services\Tenant\TenantContextResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class FinishedGoodsController extends Controller
{
    public function __construct(
        private readonly FinishedGoodsService $finishedGoods,
        private readonly TenantContextResolver $tenant
    ) {}

    public function receiveProductionOutput(Request $request, ScopedAccessService $scopedAccess): JsonResponse
    {
        Gate::authorize('inventory.receive-finished-goods');
        $data = $request->validate([
            'production_order_id' => ['required', 'uuid'],
            'final_quality_inspection_id' => ['required', 'uuid'],
            'quarantine_location_id' => ['required', 'uuid'],
            'lot_code' => ['required', 'string', 'max:120'],
            'sku_code' => ['required', 'string', 'max:100'],
            'colour_code' => ['nullable', 'string', 'max:60'],
            'size_code' => ['nullable', 'string', 'max:40'],
            'finished_quantity' => ['required', 'numeric', 'gt:0'],
            'unit_code' => ['nullable', 'string', 'max:16'],
            'received_at' => ['nullable', 'date'],
        ]);

        $scopedAccess->assertWarehouse($this->tenant->requireTenantId(), $this->tenant->requireActorId(), $data['quarantine_location_id'], 'CREATE');

        return response()->json([
            'data' => $this->finishedGoods->receiveCompletedProduction(
                $this->tenant->requireTenantId(), $this->tenant->requireActorId(), $data
            ),
        ], 201);
    }

    public function releaseLot(Request $request, string $lotId, ScopedAccessService $scopedAccess): JsonResponse
    {
        Gate::authorize('quality.release-finished-goods');
        $data = $request->validate([
            'inspection_id' => ['required', 'uuid'],
            'source_location_id' => ['required', 'uuid'],
            'destination_location_id' => ['required', 'uuid'],
            'release_quantity' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'max:2000'],
            'conditions' => ['nullable', 'array'],
        ]);

        $tenantId = $this->tenant->requireTenantId();
        $actorId = $this->tenant->requireActorId();
        $scopedAccess->assertWarehouse($tenantId, $actorId, $data['source_location_id'], 'APPROVE');
        $scopedAccess->assertWarehouse($tenantId, $actorId, $data['destination_location_id'], 'CREATE');

        return response()->json([
            'data' => $this->finishedGoods->releaseLot($this->tenant->requireTenantId(), $this->tenant->requireActorId(), $lotId, $data),
        ]);
    }

    public function storeCustomerOrder(Request $request, ScopedAccessService $scopedAccess): JsonResponse
    {
        $tenantId = $this->tenant->requireTenantId();
        $actorId = $this->tenant->requireActorId();
        $data = $request->validate([
            'legal_entity_id' => ['required', 'uuid'],
            'customer_account_id' => [
                'required',
                'uuid',
                Rule::exists('customer_accounts', 'id')
                    ->where(fn ($query) => $query->where('tenant_id', $tenantId)->where('status', 'ACTIVE')),
            ],
            'order_number' => ['required', 'string', 'max:100'],
            'channel_code' => ['required', 'in:WHOLESALE,RETAIL,RESELLER,D2C,MARKETPLACE,EXPORT,INTERNAL_TRANSFER'],
            'customer_reference' => ['nullable', 'string', 'max:120'],
            'currency' => ['required', 'string', 'size:3'],
            'ordered_at' => ['nullable', 'date'],
            'requested_delivery_date' => ['nullable', 'date'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.sku_code' => ['required', 'string', 'max:100'],
            'lines.*.style_reference' => ['nullable', 'string', 'max:120'],
            'lines.*.colour_code' => ['nullable', 'string', 'max:60'],
            'lines.*.size_code' => ['nullable', 'string', 'max:40'],
            'lines.*.description' => ['required', 'string', 'max:400'],
            'lines.*.ordered_quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_code' => ['nullable', 'string', 'max:16'],
            'lines.*.unit_price' => ['required', 'numeric', 'gte:0'],
            'lines.*.tax_code_reference' => ['nullable', 'string', 'max:80'],
        ]);

        $scopedAccess->assertEntity($tenantId, $actorId, $data['legal_entity_id'], 'CREATE');
        $scopedAccess->assertChannel($tenantId, $actorId, $data['channel_code'], 'CREATE');
        $scopedAccess->assertCustomer($tenantId, $actorId, $data['customer_account_id'], 'CREATE');
        Gate::authorize('commerce.create-customer-order');

        return response()->json([
            'data' => $this->finishedGoods->createCustomerOrder($tenantId, $actorId, $data),
        ], 201);
    }

    public function recordCreditDecision(Request $request, string $orderId, ScopedAccessService $scopedAccess): JsonResponse
    {
        $tenantId = $this->tenant->requireTenantId();
        $actorId = $this->tenant->requireActorId();
        $this->assertCustomerOrderScope($tenantId, $actorId, $orderId, 'APPROVE', $scopedAccess);
        Gate::authorize('commerce.review-credit');
        $data = $request->validate([
            'decision' => ['required', 'in:CLEAR,HELD'],
            'decision_reference' => ['required', 'string', 'max:180'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        return response()->json(['data' => $this->finishedGoods->recordCustomerCreditDecision(
            $this->tenant->requireTenantId(), $this->tenant->requireActorId(), $orderId, $data
        )], 201);
    }

    public function approveCreditException(Request $request, string $decisionId, ScopedAccessService $scopedAccess): JsonResponse
    {
        $tenantId = $this->tenant->requireTenantId();
        $actorId = $this->tenant->requireActorId();
        $decision = DB::table('customer_credit_decisions')
            ->where('tenant_id', $tenantId)
            ->where('id', $decisionId)
            ->first(['customer_order_id']);
        abort_if($decision === null, 404, 'Customer credit decision not found.');
        $this->assertCustomerOrderScope($tenantId, $actorId, (string) $decision->customer_order_id, 'APPROVE', $scopedAccess);
        Gate::authorize('commerce.approve-credit-exception');
        $data = $request->validate([
            'approval_reference' => ['required', 'string', 'max:180'],
        ]);

        return response()->json(['data' => $this->finishedGoods->approveCustomerCreditException(
            $this->tenant->requireTenantId(), $this->tenant->requireActorId(), $decisionId, $data['approval_reference']
        )]);
    }

    public function confirmCustomerOrder(Request $request, string $orderId, ScopedAccessService $scopedAccess): JsonResponse
    {
        $tenantId = $this->tenant->requireTenantId();
        $actorId = $this->tenant->requireActorId();
        $this->assertCustomerOrderScope($tenantId, $actorId, $orderId, 'APPROVE', $scopedAccess);
        Gate::authorize('commerce.confirm-customer-order');
        $data = $request->validate([
            'credit_control_decision_id' => ['required', 'uuid'],
        ]);

        return response()->json([
            'data' => $this->finishedGoods->confirmCustomerOrder($this->tenant->requireTenantId(), $this->tenant->requireActorId(), $orderId, $data['credit_control_decision_id']),
        ]);
    }

    public function reserveOrderLine(Request $request, string $lineId, ScopedAccessService $scopedAccess): JsonResponse
    {
        $tenantId = $this->tenant->requireTenantId();
        $actorId = $this->tenant->requireActorId();
        $line = DB::table('customer_order_lines')
            ->where('tenant_id', $tenantId)
            ->where('id', $lineId)
            ->first(['customer_order_id']);
        abort_if($line === null, 404, 'Customer order line not found.');
        $this->assertCustomerOrderScope($tenantId, $actorId, (string) $line->customer_order_id, 'CREATE', $scopedAccess);
        $data = $request->validate([
            'finished_goods_lot_id' => ['required', 'uuid'],
            'location_id' => ['required', 'uuid'],
            'reservation_key' => ['required', 'string', 'max:180'],
            'quantity' => ['required', 'numeric', 'gt:0'],
        ]);

        $scopedAccess->assertWarehouse($tenantId, $actorId, $data['location_id'], 'CREATE');
        Gate::authorize('inventory.reserve-finished-goods');

        return response()->json([
            'data' => $this->finishedGoods->reserveCustomerOrderLine($this->tenant->requireTenantId(), $this->tenant->requireActorId(), $lineId, $data),
        ], 201);
    }

    public function dispatchReservation(Request $request, string $reservationId, ScopedAccessService $scopedAccess): JsonResponse
    {
        $tenantId = $this->tenant->requireTenantId();
        $actorId = $this->tenant->requireActorId();
        $reservation = DB::table('finished_goods_reservations')
            ->where('tenant_id', $tenantId)
            ->where('id', $reservationId)
            ->first(['customer_order_line_id']);
        abort_if($reservation === null, 404, 'Finished-goods reservation not found.');
        $line = DB::table('customer_order_lines')
            ->where('tenant_id', $tenantId)
            ->where('id', $reservation->customer_order_line_id)
            ->first(['customer_order_id']);
        abort_if($line === null, 404, 'Customer order line not found.');
        $this->assertCustomerOrderScope($tenantId, $actorId, (string) $line->customer_order_id, 'APPROVE', $scopedAccess);
        $data = $request->validate([
            'source_location_id' => ['required', 'uuid'],
            'shipment_number' => ['required', 'string', 'max:100'],
            'shipment_mode' => ['required', 'in:ROAD,AIR,SEA,COURIER,CUSTOMER_COLLECTION,INTERNAL_TRANSFER'],
            'carrier_reference' => ['nullable', 'string', 'max:180'],
            'tracking_reference' => ['nullable', 'string', 'max:180'],
            'destination_snapshot' => ['required', 'array'],
            'destination_snapshot.name' => ['required', 'string', 'max:255'],
            'destination_snapshot.address' => ['required', 'string', 'max:1000'],
            'pack_reference' => ['nullable', 'string', 'max:120'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $scopedAccess->assertWarehouse($tenantId, $actorId, $data['source_location_id'], 'APPROVE');
        Gate::authorize('distribution.dispatch-shipment');

        return response()->json([
            'data' => $this->finishedGoods->dispatchReservedLine($this->tenant->requireTenantId(), $this->tenant->requireActorId(), $reservationId, $data),
        ], 201);
    }

    private function assertCustomerOrderScope(
        string $tenantId,
        string $actorId,
        string $orderId,
        string $permission,
        ScopedAccessService $scopedAccess,
    ): object {
        $order = DB::table('customer_orders')
            ->where('tenant_id', $tenantId)
            ->where('id', $orderId)
            ->first(['legal_entity_id', 'channel_code', 'customer_account_id']);

        abort_if($order === null, 404, 'Customer order not found in the active tenant.');

        $scopedAccess->assertEntity($tenantId, $actorId, (string) $order->legal_entity_id, $permission);
        $scopedAccess->assertChannel($tenantId, $actorId, (string) $order->channel_code, $permission);
        $scopedAccess->assertCustomer($tenantId, $actorId, (string) $order->customer_account_id, $permission);

        return $order;
    }
}

<?php

namespace App\Http\Controllers\Manufacturing;

use App\Http\Controllers\Controller;
use App\Services\Manufacturing\CuttingBundleGenealogyService;
use App\Services\Manufacturing\ManufacturingExecutionService;
use App\Services\ScopedAccessService;
use App\Services\Tenant\TenantContextResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ManufacturingController extends Controller
{
    public function __construct(
        private readonly ManufacturingExecutionService $manufacturing,
        private readonly TenantContextResolver $tenant
    ) {}

    public function indexRoutes(Request $request, ScopedAccessService $scopedAccess): JsonResponse
    {
        $this->authorizeRouteRead();
        $tenantId = $this->tenant->requireTenantId();

        $query = DB::table('process_route_versions as route')
            ->join('styles as style', function ($join): void {
                $join->on('style.tenant_id', '=', 'route.tenant_id')
                    ->on('style.id', '=', 'route.style_id');
            })
            ->join('product_briefs as brief', function ($join): void {
                $join->on('brief.tenant_id', '=', 'style.tenant_id')
                    ->on('brief.id', '=', 'style.product_brief_id');
            })
            ->join('collections as collection', function ($join): void {
                $join->on('collection.tenant_id', '=', 'brief.tenant_id')
                    ->on('collection.id', '=', 'brief.collection_id');
            })
            ->where('route.tenant_id', $tenantId)
            ->when($request->query('status'), fn ($builder, $status) => $builder->where('route.status', strtoupper((string) $status)))
            ->when($request->query('style_id'), fn ($builder, $styleId) => $builder->where('route.style_id', $styleId))
            ->orderByDesc('route.updated_at')
            ->select([
                'route.id', 'route.style_id', 'route.style_revision_no', 'route.version_no',
                'route.route_code', 'route.route_reason', 'route.status', 'route.effective_from',
                'route.effective_to', 'route.created_by', 'route.submitted_by', 'route.submitted_at',
                'route.decided_by', 'route.decided_at', 'route.decision_reason',
                'route.created_at', 'route.updated_at', 'style.style_code', 'style.name as style_name', 'collection.brand_id',
            ])
            ->selectSub(
                DB::table('process_route_steps as step')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('step.tenant_id', 'route.tenant_id')
                    ->whereColumn('step.route_version_id', 'route.id'),
                'step_count'
            );

        $query = $scopedAccess->filterBrandReadScope(
            $query,
            $tenantId,
            $this->tenant->requireActorId(),
            'collection.brand_id'
        );

        return response()->json(['data' => $query->paginate(50)]);
    }

    public function showRoute(string $routeId, ScopedAccessService $scopedAccess): JsonResponse
    {
        $this->authorizeRouteRead();
        $tenantId = $this->tenant->requireTenantId();
        $route = DB::table('process_route_versions as route')
            ->join('styles as style', function ($join): void {
                $join->on('style.tenant_id', '=', 'route.tenant_id')
                    ->on('style.id', '=', 'route.style_id');
            })
            ->join('product_briefs as brief', function ($join): void {
                $join->on('brief.tenant_id', '=', 'style.tenant_id')
                    ->on('brief.id', '=', 'style.product_brief_id');
            })
            ->join('collections as collection', function ($join): void {
                $join->on('collection.tenant_id', '=', 'brief.tenant_id')
                    ->on('collection.id', '=', 'brief.collection_id');
            })
            ->where('route.tenant_id', $tenantId)
            ->where('route.id', $routeId)
            ->first([
                'route.*', 'style.style_code', 'style.name as style_name', 'collection.brand_id',
            ]);
        abort_if($route === null, 404);
        $scopedAccess->assertBrand($tenantId, $this->tenant->requireActorId(), (string) $route->brand_id, 'READ');

        $steps = DB::table('process_route_steps')
            ->where('tenant_id', $tenantId)
            ->where('route_version_id', $routeId)
            ->orderBy('step_no')
            ->get();
        foreach ($steps as $step) {
            $step->condition_expression = is_string($step->condition_expression)
                ? json_decode($step->condition_expression, true, 512, JSON_THROW_ON_ERROR)
                : $step->condition_expression;
        }

        return response()->json(['data' => $route, 'steps' => $steps]);
    }

    private function authorizeRouteRead(): void
    {
        abort_unless(
            Gate::allows('manufacturing.manage-routes')
                || Gate::allows('manufacturing.submit-route')
                || Gate::allows('manufacturing.approve-route'),
            403,
            'The current user cannot read manufacturing route governance records.'
        );
    }

    public function storeRoute(Request $request, ScopedAccessService $scopedAccess): JsonResponse
    {
        Gate::authorize('manufacturing.manage-routes');
        $data = $request->validate([
            'style_id' => ['required', 'uuid'],
            'style_revision_no' => ['required', 'integer', 'min:1'],
            'version_no' => ['required', 'integer', 'min:1'],
            'route_code' => ['required', 'string', 'max:100'],
            'route_reason' => ['required', 'string', 'max:2000'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', function ($attribute, $value, $fail) use ($request): void {
                $effectiveFrom = $request->input('effective_from');
                if ($value !== null && $effectiveFrom !== null && $value < $effectiveFrom) {
                    $fail('The route end date cannot precede its start date.');
                }
            }],
        ]);

        $tenantId = $this->tenant->requireTenantId();
        $actorId = $this->tenant->requireActorId();
        $this->assertStyleBrandScope($scopedAccess, $tenantId, $actorId, $data['style_id'], 'CREATE');

        return response()->json(['data' => $this->manufacturing->createRouteVersion($tenantId, $actorId, $data)], 201);
    }

    public function addRouteSteps(Request $request, string $routeId, ScopedAccessService $scopedAccess): JsonResponse
    {
        Gate::authorize('manufacturing.manage-routes');
        $data = $request->validate([
            'steps' => ['required', 'array', 'min:1', 'max:120'],
            'steps.*.step_code' => ['required', 'string', 'max:80'],
            'steps.*.department_code' => ['required', 'in:PRODUCT_ENGINEERING,CUTTING,PRINTING,EMBROIDERY,SEWING,WASHING,DYEING,SPECIAL_PROCESS,FINISHING,PRESSING,PACKING,QUALITY,SUBCONTRACT'],
            'steps.*.operation_name' => ['required', 'string', 'max:180'],
            'steps.*.process_type' => ['required', 'string', 'max:40'],
            'steps.*.is_optional' => ['sometimes', 'boolean'],
            'steps.*.condition_expression' => ['nullable', 'array'],
            'steps.*.predecessor_step_no' => ['nullable', 'integer', 'min:1'],
            'steps.*.subcontract_allowed' => ['sometimes', 'boolean'],
            'steps.*.quality_gate' => ['sometimes', 'boolean'],
            'steps.*.standard_minutes' => ['nullable', 'numeric', 'gte:0'],
            'steps.*.required_skill_code' => ['nullable', 'string', 'max:80'],
            'steps.*.work_instruction_reference' => ['nullable', 'string', 'max:180'],
        ]);

        $tenantId = $this->tenant->requireTenantId();
        $actorId = $this->tenant->requireActorId();
        $route = DB::table('process_route_versions')
            ->where('tenant_id', $tenantId)
            ->where('id', $routeId)
            ->first(['style_id']);
        abort_if($route === null, 404);
        $this->assertStyleBrandScope($scopedAccess, $tenantId, $actorId, (string) $route->style_id, 'CREATE');

        foreach ($data['steps'] as $step) {
            $scopedAccess->assertDepartmentCode($tenantId, $actorId, $step['department_code'], 'CREATE');
        }

        return response()->json(['data' => $this->manufacturing->addRouteSteps($this->tenant->requireTenantId(), $routeId, $data['steps'])]);
    }

    public function submitRoute(string $routeId, ScopedAccessService $scopedAccess): JsonResponse
    {
        Gate::authorize('manufacturing.submit-route');
        $tenantId = $this->tenant->requireTenantId();
        $actorId = $this->tenant->requireActorId();
        $route = DB::table('process_route_versions')->where('tenant_id', $tenantId)->where('id', $routeId)->first(['style_id']);
        abort_if($route === null, 404);
        $this->assertStyleBrandScope($scopedAccess, $tenantId, $actorId, (string) $route->style_id, 'CREATE');

        return response()->json(['data' => $this->manufacturing->submitRoute($tenantId, $actorId, $routeId)]);
    }

    public function decideRoute(Request $request, string $routeId, ScopedAccessService $scopedAccess): JsonResponse
    {
        Gate::authorize('manufacturing.approve-route');
        $data = $request->validate([
            'approve' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $tenantId = $this->tenant->requireTenantId();
        $actorId = $this->tenant->requireActorId();
        $route = DB::table('process_route_versions')->where('tenant_id', $tenantId)->where('id', $routeId)->first(['style_id']);
        abort_if($route === null, 404);
        $this->assertStyleBrandScope($scopedAccess, $tenantId, $actorId, (string) $route->style_id, 'APPROVE');

        return response()->json(['data' => $this->manufacturing->decideRoute($tenantId, $actorId, $routeId, $data['approve'], $data['reason'])]);
    }

    public function storeProductionOrder(Request $request, ScopedAccessService $scopedAccess): JsonResponse
    {
        Gate::authorize('manufacturing.create-production-order');
        $data = $request->validate([
            'legal_entity_id' => ['required', 'uuid'],
            'site_id' => ['required', 'uuid'],
            'order_code' => ['required', 'string', 'max:100'],
            'tech_pack_version_id' => ['required', 'uuid'],
            'route_version_id' => ['required', 'uuid'],
            'planned_quantity' => ['required', 'numeric', 'gt:0'],
            'unit_code' => ['nullable', 'string', 'max:16'],
            'planned_start_date' => ['nullable', 'date'],
            'planned_end_date' => ['nullable', 'date', 'after_or_equal:planned_start_date'],
        ]);

        $tenantId = $this->tenant->requireTenantId();
        $actorId = $this->tenant->requireActorId();
        $scopedAccess->assertEntity($tenantId, $actorId, $data['legal_entity_id'], 'CREATE');
        $scopedAccess->assertSite($tenantId, $actorId, $data['site_id'], 'CREATE');
        $styleId = DB::table('tech_pack_versions')->where('tenant_id', $tenantId)->where('id', $data['tech_pack_version_id'])->value('style_id');
        if ($styleId !== null) {
            $this->assertStyleBrandScope($scopedAccess, $tenantId, $actorId, (string) $styleId, 'CREATE');
        }

        return response()->json(['data' => $this->manufacturing->createProductionOrder($this->tenant->requireTenantId(), $this->tenant->requireActorId(), $data)], 201);
    }

    public function releaseProductionOrder(string $orderId): JsonResponse
    {
        Gate::authorize('manufacturing.release-production-order');

        return response()->json(['data' => $this->manufacturing->releaseProductionOrder($this->tenant->requireTenantId(), $this->tenant->requireActorId(), $orderId)]);
    }

    public function startProductionOrder(string $orderId): JsonResponse
    {
        Gate::authorize('manufacturing.start-production-order');

        return response()->json(['data' => $this->manufacturing->startProductionOrder($this->tenant->requireTenantId(), $orderId)]);
    }

    public function listCuttingBundles(string $orderId, ScopedAccessService $scopedAccess): JsonResponse
    {
        Gate::authorize('manufacturing.record-execution');
        $tenantId = $this->tenant->requireTenantId();
        $actorId = $this->tenant->requireActorId();
        $this->assertProductionOrderResourceScope($scopedAccess, $tenantId, $actorId, $orderId, 'READ');

        return response()->json(['data' => DB::table('cutting_bundles')
            ->where('tenant_id', $tenantId)
            ->where('production_order_id', $orderId)
            ->orderBy('bundle_code')
            ->paginate(100)]);
    }

    public function createCuttingBundle(
        Request $request,
        string $orderId,
        CuttingBundleGenealogyService $genealogy,
        ScopedAccessService $scopedAccess
    ): JsonResponse {
        Gate::authorize('manufacturing.record-execution');
        $data = $request->validate([
            'event_key' => ['required', 'string', 'max:100'],
            'fabric_roll_id' => ['required', 'uuid'],
            'bundle_code' => ['required', 'string', 'max:120'],
            'cut_plan_reference' => ['nullable', 'string', 'max:120'],
            'marker_reference' => ['nullable', 'string', 'max:120'],
            'panel_quantity' => ['required', 'integer', 'min:1'],
            'size_breakdown' => ['sometimes', 'array'],
            'size_breakdown.*' => ['integer', 'min:1'],
            'shade_code' => ['nullable', 'string', 'max:80'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
            'occurred_at' => ['nullable', 'date'],
        ]);

        $tenantId = $this->tenant->requireTenantId();
        $actorId = $this->tenant->requireActorId();
        $this->assertProductionOrderResourceScope($scopedAccess, $tenantId, $actorId, $orderId, 'CREATE', true);

        return response()->json(['data' => $genealogy->createBundle($tenantId, $actorId, $orderId, $data)], 201);
    }

    public function splitCuttingBundle(
        Request $request,
        string $bundleId,
        CuttingBundleGenealogyService $genealogy,
        ScopedAccessService $scopedAccess
    ): JsonResponse {
        Gate::authorize('manufacturing.record-execution');
        $data = $request->validate([
            'event_key' => ['required', 'string', 'max:100'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
            'children' => ['required', 'array', 'min:2', 'max:20'],
            'children.*.bundle_code' => ['required', 'string', 'max:120'],
            'children.*.panel_quantity' => ['required', 'integer', 'min:1'],
        ]);

        $tenantId = $this->tenant->requireTenantId();
        $actorId = $this->tenant->requireActorId();
        $source = DB::table('cutting_bundles')->where('tenant_id', $tenantId)->where('id', $bundleId)->first(['production_order_id']);
        abort_if($source === null, 404);
        $this->assertProductionOrderResourceScope($scopedAccess, $tenantId, $actorId, (string) $source->production_order_id, 'CREATE', true);

        return response()->json(['data' => $genealogy->splitBundle($tenantId, $actorId, $bundleId, $data)]);
    }

    public function mergeCuttingBundles(
        Request $request,
        string $orderId,
        CuttingBundleGenealogyService $genealogy,
        ScopedAccessService $scopedAccess
    ): JsonResponse {
        Gate::authorize('manufacturing.record-execution');
        $data = $request->validate([
            'event_key' => ['required', 'string', 'max:100'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
            'bundle_code' => ['required', 'string', 'max:120'],
            'source_bundle_ids' => ['required', 'array', 'min:2', 'max:20'],
            'source_bundle_ids.*' => ['required', 'uuid', 'distinct'],
        ]);

        $tenantId = $this->tenant->requireTenantId();
        $actorId = $this->tenant->requireActorId();
        $this->assertProductionOrderResourceScope($scopedAccess, $tenantId, $actorId, $orderId, 'CREATE', true);

        return response()->json(['data' => $genealogy->mergeBundles($tenantId, $actorId, $orderId, $data)]);
    }

    public function showCuttingBundleGenealogy(string $bundleId, ScopedAccessService $scopedAccess): JsonResponse
    {
        Gate::authorize('manufacturing.record-execution');
        $tenantId = $this->tenant->requireTenantId();
        $actorId = $this->tenant->requireActorId();
        $bundle = DB::table('cutting_bundles')->where('tenant_id', $tenantId)->where('id', $bundleId)->first();
        abort_if($bundle === null, 404);
        $this->assertProductionOrderResourceScope($scopedAccess, $tenantId, $actorId, (string) $bundle->production_order_id, 'READ');

        return response()->json([
            'data' => $bundle,
            'incoming' => DB::table('cutting_bundle_genealogy')->where('tenant_id', $tenantId)->where('target_bundle_id', $bundleId)->orderBy('created_at')->get(),
            'outgoing' => DB::table('cutting_bundle_genealogy')->where('tenant_id', $tenantId)->where('source_bundle_id', $bundleId)->orderBy('created_at')->get(),
            'events' => DB::table('bundle_operation_events')->where('tenant_id', $tenantId)->where('bundle_id', $bundleId)->orderBy('occurred_at')->get(),
        ]);
    }

    private function assertProductionOrderResourceScope(
        ScopedAccessService $scopedAccess,
        string $tenantId,
        string $actorId,
        string $orderId,
        string $permission,
        bool $cuttingMutation = false
    ): object {
        $order = DB::table('production_orders')->where('tenant_id', $tenantId)->where('id', $orderId)
            ->first(['id', 'site_id', 'style_id']);
        abort_if($order === null, 404);
        $scopedAccess->assertSite($tenantId, $actorId, (string) $order->site_id, $permission);
        $this->assertStyleBrandScope($scopedAccess, $tenantId, $actorId, (string) $order->style_id, $permission);
        if ($cuttingMutation) {
            $scopedAccess->assertDepartmentCode($tenantId, $actorId, 'CUTTING', 'CREATE');
        }

        return $order;
    }

    private function assertStyleBrandScope(
        ScopedAccessService $scopedAccess,
        string $tenantId,
        string $actorId,
        string $styleId,
        string $permission
    ): void {
        $brandId = DB::table('styles as style')
            ->join('product_briefs as brief', function ($join): void {
                $join->on('brief.tenant_id', '=', 'style.tenant_id')
                    ->on('brief.id', '=', 'style.product_brief_id');
            })
            ->join('collections as collection', function ($join): void {
                $join->on('collection.tenant_id', '=', 'brief.tenant_id')
                    ->on('collection.id', '=', 'brief.collection_id');
            })
            ->where('style.tenant_id', $tenantId)
            ->where('style.id', $styleId)
            ->value('collection.brand_id');

        abort_if($brandId === null, 404, 'The style does not resolve to a tenant-owned brand.');
        $scopedAccess->assertBrand($tenantId, $actorId, (string) $brandId, $permission);
    }

    public function recordOperationEvent(Request $request, string $orderId, string $operationId): JsonResponse
    {
        Gate::authorize('manufacturing.record-execution');
        $data = $request->validate([
            'event_key' => ['required', 'string', 'max:160'],
            'event_type' => ['required', 'in:START,OUTPUT,DEFECT,DOWNTIME,BLOCK,UNBLOCK,COMPLETE,SKIP'],
            'quantity' => ['nullable', 'numeric', 'gt:0'],
            'downtime_minutes' => ['nullable', 'numeric', 'gt:0'],
            'reason_code' => ['nullable', 'string', 'max:80'],
            'reason_detail' => ['nullable', 'string', 'max:2000'],
            'operator_reference' => ['nullable', 'string', 'max:120'],
            'workstation_reference' => ['nullable', 'string', 'max:120'],
            'source_device_reference' => ['nullable', 'string', 'max:160'],
            'occurred_at' => ['nullable', 'date'],
        ]);

        return response()->json(['data' => $this->manufacturing->recordOperationEvent($this->tenant->requireTenantId(), $this->tenant->requireActorId(), $orderId, $operationId, $data)], 201);
    }
}

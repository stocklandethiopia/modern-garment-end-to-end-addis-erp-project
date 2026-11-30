<?php

namespace App\Http\Controllers\Manufacturing;

use App\Http\Controllers\Controller;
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

    public function indexRoutes(Request $request): JsonResponse
    {
        $this->authorizeRouteRead();
        $tenantId = $this->tenant->requireTenantId();

        $query = DB::table('process_route_versions as route')
            ->join('styles as style', function ($join): void {
                $join->on('style.tenant_id', '=', 'route.tenant_id')
                    ->on('style.id', '=', 'route.style_id');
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
                'route.created_at', 'route.updated_at', 'style.style_code', 'style.name as style_name',
            ])
            ->selectSub(
                DB::table('process_route_steps as step')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('step.tenant_id', 'route.tenant_id')
                    ->whereColumn('step.route_version_id', 'route.id'),
                'step_count'
            );

        return response()->json(['data' => $query->paginate(50)]);
    }

    public function showRoute(string $routeId): JsonResponse
    {
        $this->authorizeRouteRead();
        $tenantId = $this->tenant->requireTenantId();
        $route = DB::table('process_route_versions as route')
            ->join('styles as style', function ($join): void {
                $join->on('style.tenant_id', '=', 'route.tenant_id')
                    ->on('style.id', '=', 'route.style_id');
            })
            ->where('route.tenant_id', $tenantId)
            ->where('route.id', $routeId)
            ->first([
                'route.*', 'style.style_code', 'style.name as style_name',
            ]);
        abort_if($route === null, 404);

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

    public function storeRoute(Request $request): JsonResponse
    {
        Gate::authorize('manufacturing.manage-routes');
        $data = $request->validate([
            'style_id' => ['required', 'uuid'],
            'style_revision_no' => ['required', 'integer', 'min:1'],
            'version_no' => ['required', 'integer', 'min:1'],
            'route_code' => ['required', 'string', 'max:100'],
            'route_reason' => ['required', 'string', 'max:2000'],
            'effective_from' => ['nullable', 'date'],
        ]);

        return response()->json(['data' => $this->manufacturing->createRouteVersion($this->tenant->requireTenantId(), $this->tenant->requireActorId(), $data)], 201);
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

        foreach ($data['steps'] as $step) {
            $scopedAccess->assertDepartmentCode($this->tenant->requireTenantId(), $this->tenant->requireActorId(), $step['department_code'], 'CREATE');
        }

        return response()->json(['data' => $this->manufacturing->addRouteSteps($this->tenant->requireTenantId(), $routeId, $data['steps'])]);
    }

    public function submitRoute(string $routeId): JsonResponse
    {
        Gate::authorize('manufacturing.submit-route');

        return response()->json(['data' => $this->manufacturing->submitRoute($this->tenant->requireTenantId(), $this->tenant->requireActorId(), $routeId)]);
    }

    public function decideRoute(Request $request, string $routeId): JsonResponse
    {
        Gate::authorize('manufacturing.approve-route');
        $data = $request->validate([
            'approve' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        return response()->json(['data' => $this->manufacturing->decideRoute($this->tenant->requireTenantId(), $this->tenant->requireActorId(), $routeId, $data['approve'], $data['reason'])]);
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

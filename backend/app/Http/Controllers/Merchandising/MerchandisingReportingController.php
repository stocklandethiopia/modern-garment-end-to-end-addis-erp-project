<?php

namespace App\Http\Controllers\Merchandising;

use App\Http\Controllers\Controller;
use App\Services\Merchandising\MerchandisingDashboardService;
use App\Services\ScopedAccessService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;

class MerchandisingReportingController extends Controller
{
    public function dashboard(
        MerchandisingDashboardService $dashboardService,
        TenantContext $tenantContext,
        ScopedAccessService $scopedAccess,
    ): JsonResponse {
        return response()->json($dashboardService->dashboard($tenantContext, $scopedAccess));
    }
}

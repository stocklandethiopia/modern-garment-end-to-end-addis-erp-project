<?php

namespace Tests\Feature;

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TenantRouteBoundaryTest extends TestCase
{
    public function test_every_customer_api_route_resolves_an_authenticated_tenant_context(): void
    {
        $publicRoutes = [
            'api/v1/health',
            'api/v1/auth/tokens',
            'api/v1/invitations/register',
        ];

        $identityOnlyRoutes = [
            'api/v1/tenants',
            'api/v1/auth/tokens/current',
            'api/v1/invitations/accept',
        ];

        $tenantRoutes = [];
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/v1/')) {
                continue;
            }

            if (in_array($route->uri(), $publicRoutes, true)
                || in_array($route->uri(), $identityOnlyRoutes, true)
                || str_starts_with($route->uri(), 'api/v1/platform/')) {
                continue;
            }

            $tenantRoutes[] = $route;
        }

        self::assertNotEmpty($tenantRoutes, 'The API must expose tenant workspace routes.');

        foreach ($tenantRoutes as $route) {
            $middleware = $route->gatherMiddleware();
            self::assertContains('auth:sanctum', $middleware, $this->describe($route).' must authenticate a global user.');
            self::assertContains('token.ability:erp:access', $middleware, $this->describe($route).' must require ERP access ability.');
            self::assertContains('tenant.context', $middleware, $this->describe($route).' must establish and validate tenant context.');
            self::assertNotContains('identity.context', $middleware, $this->describe($route).' must not replace customer tenant context with global-only identity context.');
        }
    }

    public function test_global_platform_api_routes_are_identity_scoped_and_never_enter_a_customer_tenant(): void
    {
        $platformRoutes = [];
        foreach (Route::getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'api/v1/platform/')) {
                $platformRoutes[] = $route;
            }
        }

        self::assertNotEmpty($platformRoutes, 'Global platform administration routes must be registered.');

        foreach ($platformRoutes as $route) {
            $middleware = $route->gatherMiddleware();
            self::assertContains('auth:sanctum', $middleware, $this->describe($route).' must authenticate the operator identity.');
            self::assertContains('token.ability:erp:access', $middleware, $this->describe($route).' must require the ERP token ability.');
            self::assertContains('identity.context', $middleware, $this->describe($route).' must resolve global identity context.');
            self::assertNotContains('tenant.context', $middleware, $this->describe($route).' must not inherit a customer tenant context.');
        }
    }

    public function test_tenant_discovery_is_authenticated_but_does_not_choose_a_tenant_on_behalf_of_the_user(): void
    {
        $route = Route::getRoutes()->match(
            request()->create('/api/v1/tenants', 'GET'),
        );
        $middleware = $route->gatherMiddleware();

        self::assertContains('auth:sanctum', $middleware);
        self::assertContains('token.ability:tenant:select', $middleware);
        self::assertNotContains('tenant.context', $middleware);
        self::assertNotContains('identity.context', $middleware);
    }

    private function describe(RoutingRoute $route): string
    {
        return implode('|', $route->methods()).' /'.$route->uri();
    }
}

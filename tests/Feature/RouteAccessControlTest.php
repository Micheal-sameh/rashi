<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

/**
 * Sweeps every registered route group and checks the auth gate in front of it,
 * so a newly added route that forgets its middleware fails here.
 */
class RouteAccessControlTest extends TestCase
{
    use CreatesRoleUsers, RefreshDatabase;

    /** @return list<array{string, string, Route}> */
    private function routesWith(callable $filter): array
    {
        $found = [];
        foreach (RouteFacade::getRoutes() as $route) {
            if (! $filter($route)) {
                continue;
            }
            $uri = '/'.ltrim(preg_replace('/\{[^}]+\}/', '1', $route->uri()), '/');
            foreach ($route->methods() as $method) {
                if ($method === 'HEAD') {
                    continue;
                }
                $found[] = [$method, $uri, $route];
            }
        }

        return $found;
    }

    private function isWebAdminRoute(Route $route): bool
    {
        return in_array('role:admin', $route->gatherMiddleware(), true)
            && ! str_starts_with($route->uri(), 'api/');
    }

    public function test_admin_routes_are_discovered(): void
    {
        $this->assertGreaterThan(60, count($this->routesWith(fn ($r) => $this->isWebAdminRoute($r))));
    }

    public function test_guests_are_redirected_to_login_on_every_admin_web_route(): void
    {
        foreach ($this->routesWith(fn ($r) => $this->isWebAdminRoute($r)) as [$method, $uri]) {
            $response = $this->call($method, $uri);

            $this->assertSame(302, $response->getStatusCode(), "Guest {$method} {$uri} should redirect");
            $this->assertStringContainsString('/admin/auth/login', $response->headers->get('Location'), "Guest {$method} {$uri}");
        }
    }

    public function test_non_admin_users_are_forbidden_on_every_admin_web_route(): void
    {
        $this->actingAs($this->makeUser());

        foreach ($this->routesWith(fn ($r) => $this->isWebAdminRoute($r)) as [$method, $uri]) {
            $response = $this->call($method, $uri);

            $this->assertSame(403, $response->getStatusCode(), "Non-admin {$method} {$uri} should be forbidden");
        }
    }

    public function test_guests_get_401_on_every_sanctum_protected_api_route(): void
    {
        $routes = $this->routesWith(
            fn ($r) => str_starts_with($r->uri(), 'api/')
                && count(array_filter($r->gatherMiddleware(), fn ($m) => is_string($m) && str_starts_with($m, 'auth:sanctum'))) > 0
        );
        $this->assertGreaterThan(30, count($routes));

        foreach ($routes as [$method, $uri]) {
            $response = $this->json($method, $uri);

            $this->assertSame(401, $response->getStatusCode(), "Guest {$method} {$uri} should be 401");
        }
    }

    public function test_public_api_routes_do_not_require_authentication(): void
    {
        $this->getJson('/api/versions')->assertOk();
    }
}

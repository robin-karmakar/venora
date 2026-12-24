<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminRouteProtectionTest extends TestCase
{
    use RefreshDatabase;

    /** @return \Illuminate\Support\Collection<int, array{0:string,1:string}> method + uri pairs under /admin */
    private function adminRoutes()
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn($route) => $route->uri() === 'admin' || str_starts_with($route->uri(), 'admin/'))
            ->flatMap(function ($route) {
                $uri = '/' . preg_replace('/\{[^}]+\}/', '1', $route->uri());

                return collect($route->methods())->reject(fn($m) => $m === 'HEAD')->map(fn($m) => [$m, $uri]);
            })
            ->values();
    }

    public function test_the_admin_area_has_routes_to_protect(): void
    {
        $this->assertGreaterThan(25, $this->adminRoutes()->count());
    }

    public function test_every_admin_route_sends_guests_to_login(): void
    {
        foreach ($this->adminRoutes() as [$method, $uri]) {
            $this->call($method, $uri)->assertRedirect(route('login'), "{$method} {$uri} is open to guests");
        }
    }

    public function test_no_admin_route_works_for_a_customer(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'customer']));

        foreach ($this->adminRoutes() as [$method, $uri]) {
            $status = $this->call($method, $uri)->getStatusCode();

            // 403 = blocked by the admin middleware. 404 happens when the fake id "1" is
            // resolved before the middleware runs. Anything else means a customer got in.
            $this->assertContains($status, [403, 404], "{$method} {$uri} returned {$status} for a customer");
        }
    }
}
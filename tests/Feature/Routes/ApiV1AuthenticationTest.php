<?php

namespace Tests\Feature\Routes;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Guards the authentication boundary of the whole v1 API. Routes are read from
 * the router, so a new endpoint is covered automatically: if someone adds a
 * route and forgets the auth middleware, this test fails.
 */
class ApiV1AuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * The only v1 endpoints reachable without a token.
     */
    private const PUBLIC_ROUTES = [
        'api.v1.auth.login',
        'api.v1.auth.password.email',
        'api.v1.auth.password.reset',
    ];

    /**
     * @return list<Route>
     */
    private function v1Routes(): array
    {
        return array_values(array_filter(
            RouteFacade::getRoutes()->getRoutes(),
            fn (Route $route): bool => Str::startsWith((string) $route->getName(), 'api.v1.'),
        ));
    }

    private function urlFor(Route $route): string
    {
        // Fill any {parameter} with a placeholder; authentication runs before model binding.
        return '/'.preg_replace('/\{[^}]+\}/', 'placeholder', $route->uri());
    }

    public function test_every_v1_route_except_login_and_password_reset_requires_authentication(): void
    {
        $protected = array_filter($this->v1Routes(), fn (Route $route): bool => ! in_array($route->getName(), self::PUBLIC_ROUTES, true));

        $this->assertNotEmpty($protected);

        foreach ($protected as $route) {
            $this->assertContains('auth:sanctum', $route->gatherMiddleware(), "Route [{$route->getName()}] is missing auth:sanctum.");
            $this->assertContains('active', $route->gatherMiddleware(), "Route [{$route->getName()}] is missing the active-account check.");

            $method = $route->methods()[0];
            $this->json($method, $this->urlFor($route))
                ->assertUnauthorized();
        }
    }

    public function test_public_routes_are_exactly_login_and_password_reset(): void
    {
        $public = array_values(array_map(
            fn (Route $route): string => $route->getName(),
            array_filter($this->v1Routes(), fn (Route $route): bool => ! in_array('auth:sanctum', $route->gatherMiddleware(), true)),
        ));

        $this->assertEqualsCanonicalizing(self::PUBLIC_ROUTES, $public);
    }

    public function test_content_endpoint_returns_200_with_a_valid_token(): void
    {
        Department::factory()->create();
        $token = User::factory()->create()->createToken('website')->plainTextToken;

        $this->withToken($token)->getJson(route('api.v1.departments.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_content_endpoint_returns_401_for_an_invalid_token(): void
    {
        $this->withToken('1|forged-token')->getJson(route('api.v1.departments.index'))->assertUnauthorized();
    }

    public function test_content_endpoint_returns_401_for_an_expired_token(): void
    {
        $token = User::factory()->create()->createToken('website', ['*'], now()->addHour())->plainTextToken;

        $this->travel(2)->hours();

        $this->withToken($token)->getJson(route('api.v1.departments.index'))->assertUnauthorized();
    }

    public function test_submission_endpoint_returns_403_for_a_deactivated_account(): void
    {
        $user = User::factory()->inactive()->create();

        $this->withToken($user->createToken('website')->plainTextToken)
            ->postJson(route('api.v1.inquiries.store'), [])
            ->assertForbidden();

        $this->assertDatabaseEmpty('inquiries');
    }

    public function test_unauthenticated_submission_is_not_stored(): void
    {
        $this->postJson(route('api.v1.inquiries.store'), [
            'name' => 'Ada Obi',
            'email' => 'ada@example.com',
            'subject' => 'Website',
            'message' => 'We need a new website for our school.',
        ])->assertUnauthorized();

        $this->assertDatabaseEmpty('inquiries');
    }
}

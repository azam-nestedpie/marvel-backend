<?php

namespace Tests\Feature\Routes;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Guards the admin panel's access boundaries. Routes are read from the router,
 * so a new admin endpoint is covered automatically.
 */
class AdminRoutesTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return list<Route>
     */
    private function adminApiRoutes(): array
    {
        return array_values(array_filter(
            RouteFacade::getRoutes()->getRoutes(),
            fn (Route $route): bool => Str::startsWith((string) $route->getName(), 'admin.api.') && ! in_array($route->getName(), ['admin.api.invitations.show', 'admin.api.invitations.accept'], true) && ! $route->isFallback,
        ));
    }

    public function test_every_admin_api_route_except_login_requires_an_active_signed_in_user(): void
    {
        foreach ($this->adminApiRoutes() as $route) {
            $this->assertContains('auth', $route->gatherMiddleware(), "Route [{$route->getName()}] is missing auth.");
            $this->assertContains('active', $route->gatherMiddleware(), "Route [{$route->getName()}] is missing the active-account check.");

            $uri = '/'.preg_replace('/\{[^}]+\}/', '1', $route->uri());
            $this->json($route->methods()[0], $uri)->assertUnauthorized();
        }
    }

    #[TestWith(['GET', '/admin/api/users'])]
    #[TestWith(['POST', '/admin/api/invitations'])]
    #[TestWith(['GET', '/admin/api/activity'])]
    #[TestWith(['GET', '/admin/api/settings'])]
    #[TestWith(['PUT', '/admin/api/settings'])]
    #[TestWith(['GET', '/admin/api/newsletter-subscribers'])]
    #[TestWith(['GET', '/admin/api/newsletter-subscribers/export'])]
    public function test_editors_get_403_on_admin_only_endpoints(string $method, string $uri): void
    {
        $this->actingAs(User::factory()->create())->json($method, $uri)->assertForbidden();
    }

    public function test_editors_cannot_delete_submissions_but_admins_can(): void
    {
        $inquiry = Inquiry::factory()->create();

        $this->actingAs(User::factory()->create())->deleteJson(route('admin.api.inquiries.destroy', $inquiry->id))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->deleteJson(route('admin.api.inquiries.destroy', $inquiry->id))->assertNoContent();

        $this->assertSoftDeleted($inquiry);
    }

    public function test_editors_can_triage_submissions(): void
    {
        $inquiry = Inquiry::factory()->create();

        $this->actingAs(User::factory()->create())
            ->putJson(route('admin.api.inquiries.update', $inquiry->id), ['status' => 'read'])
            ->assertOk();
    }

    public function test_unknown_admin_api_path_returns_json_404(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/admin/api/does-not-exist')->assertNotFound()->assertJson(['message' => 'Not found.']);
    }

    #[TestWith(['/admin'])]
    #[TestWith(['/admin/login'])]
    #[TestWith(['/admin/projects/12'])]
    public function test_admin_pages_serve_the_single_page_app(string $uri): void
    {
        $this->get($uri)
            ->assertOk()
            ->assertSee('<div id="admin"', false)
            ->assertSee('noindex', false);
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

/**
 * Swagger UI at /api-docs and the spec in docs/api/openapi.yaml.
 */
class ApiDocsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login_by_default()
    {
        $this->get('/api-docs')->assertRedirect(route('login'));
        $this->get('/api-docs/openapi.yaml')->assertRedirect(route('login'));
    }

    public function test_staff_can_open_the_docs()
    {
        $this->signInAs($this->userWithRole('Super Admin'))
            ->get('/api-docs')
            ->assertOk()
            ->assertSee('swagger-ui', false)
            ->assertSee(route('api-docs.spec'), false);

        $this->signInAs($this->userWithRole('Super Admin'))
            ->get('/api-docs/openapi.yaml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/yaml; charset=utf-8');
    }

    public function test_docs_can_be_made_public()
    {
        config(['app.api_docs_public' => true]);

        $this->get('/api-docs')->assertOk();
        $this->get('/api-docs/openapi.yaml')->assertOk();
    }

    /** Fails when an API route is added or removed without updating the spec. */
    public function test_spec_documents_every_api_route()
    {
        $spec = Yaml::parseFile(base_path('docs/api/openapi.yaml'));
        $documented = [];
        foreach ($spec['paths'] as $path => $operations) {
            foreach (array_keys($operations) as $method) {
                $documented[] = strtoupper($method) . ' ' . $path;
            }
        }

        $missing = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (strpos($uri, 'api/') !== 0) {
                continue;
            }
            $path = str_replace('?}', '}', substr($uri, 3));
            $methods = array_diff($route->methods(), ['HEAD', 'OPTIONS']);
            $covered = collect($methods)->contains(fn ($m) => in_array("{$m} {$path}", $documented, true));
            if (!$covered) {
                $missing[] = implode('|', $methods) . ' ' . $path;
            }
        }

        $this->assertSame([], $missing, 'Add these routes to docs/api/openapi.yaml');
    }
}

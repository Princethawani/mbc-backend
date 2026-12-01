<?php

namespace App\Http\Controllers;

/**
 * Swagger UI for the mobile API at /api-docs, reading docs/api/openapi.yaml.
 *
 * Portal staff only, unless API_DOCS_PUBLIC=true (e.g. on a dev server for the
 * mobile developers). Checked per request, so it also works with route:cache.
 */
class ApiDocsController extends Controller
{
    public function __construct()
    {
        if (!config('app.api_docs_public')) {
            $this->middleware(['auth:sanctum', config('jetstream.auth_session'), 'staff']);
        }
    }

    public function index()
    {
        return view('api-docs.index');
    }

    public function spec()
    {
        // A normal response, not response()->file(): the web middleware adds headers via ->header().
        return response(file_get_contents(base_path('docs/api/openapi.yaml')), 200, [
            'Content-Type' => 'application/yaml; charset=utf-8',
            'Cache-Control' => 'no-cache',
        ]);
    }
}

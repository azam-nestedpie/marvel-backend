<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

abstract class ApiController extends Controller
{
    /**
     * The requested page size, clamped to the configured maximum.
     */
    protected function perPage(Request $request): int
    {
        return max(1, min(
            $request->integer('per_page', config('marvel.pagination.per_page')),
            config('marvel.pagination.max_per_page'),
        ));
    }

    /**
     * Query parameters that affect a listing, used to build its cache key.
     *
     * @param  list<string>  $filters
     * @return array<string, mixed>
     */
    protected function listingParameters(Request $request, array $filters, bool $paginated = false): array
    {
        $parameters = $request->only($filters);

        if ($paginated) {
            $parameters['page'] = max(1, $request->integer('page', 1));
            $parameters['per_page'] = $this->perPage($request);
        }

        return $parameters;
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\TeamMemberResource;
use App\Models\TeamMember;
use App\Support\ContentCache;
use Illuminate\Http\JsonResponse;

class TeamMemberController extends ApiController
{
    public function index(): JsonResponse
    {
        return ContentCache::response('team-members.index', fn () => TeamMemberResource::collection(
            TeamMember::query()
                ->published()
                ->with('department:id,name,slug')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ));
    }
}

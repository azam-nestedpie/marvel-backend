<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Resources\V1\UserResource;
use Illuminate\Http\Request;

class CurrentUserController extends ApiController
{
    /**
     * The signed-in staff member's profile.
     */
    public function show(Request $request): UserResource
    {
        return UserResource::make($request->user());
    }
}

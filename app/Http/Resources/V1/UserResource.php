<?php

namespace App\Http\Resources\V1;

use App\Models\User;
use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar_url' => Media::url($this->avatar),
            'role' => $this->primaryRole()?->value,
            'role_label' => $this->primaryRole()?->label(),
            'roles' => $this->getRoleNames()->values(),
            'permissions' => $this->permissionNames(),
            'two_factor_enabled' => $this->hasTwoFactorEnabled(),
            'is_active' => $this->is_active,
            'last_login_at' => $this->last_login_at?->toIso8601String(),
        ];
    }
}

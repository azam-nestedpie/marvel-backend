<?php

namespace App\Http\Resources\V1;

use App\Models\TeamMember;
use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TeamMember
 */
class TeamMemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'position' => $this->position,
            'bio' => $this->bio,
            'photo_url' => Media::url($this->photo),
            'social_links' => $this->social_links ?? (object) [],
            'department' => $this->whenLoaded('department', fn () => $this->department?->only(['name', 'slug'])),
        ];
    }
}

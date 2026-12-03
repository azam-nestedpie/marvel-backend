<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\Department;
use App\Models\TeamMember;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\AuthenticatesApiRequests;
use Tests\TestCase;

class TeamMemberControllerTest extends TestCase
{
    use AuthenticatesApiRequests, LazilyRefreshDatabase;

    public function test_index_returns_published_members_in_order_with_their_department(): void
    {
        $department = Department::factory()->create();
        $second = TeamMember::factory()->create(['sort_order' => 2]);
        $first = TeamMember::factory()->for($department)->create(['sort_order' => 1]);
        TeamMember::factory()->create(['is_published' => false]);

        $this->getJson(route('api.v1.team-members.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $first->id)
            ->assertJsonPath('data.0.department.slug', $department->slug)
            ->assertJsonPath('data.1.id', $second->id);
    }
}

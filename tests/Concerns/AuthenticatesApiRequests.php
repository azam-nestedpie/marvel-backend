<?php

namespace Tests\Concerns;

use App\Models\User;
use Laravel\Sanctum\Sanctum;

/**
 * Signs every request in the test in as an active API user. Laravel calls
 * setUpAuthenticatesApiRequests() automatically for classes using this trait.
 */
trait AuthenticatesApiRequests
{
    protected User $apiUser;

    protected function setUpAuthenticatesApiRequests(): void
    {
        $this->apiUser = User::factory()->create();

        Sanctum::actingAs($this->apiUser);
    }
}

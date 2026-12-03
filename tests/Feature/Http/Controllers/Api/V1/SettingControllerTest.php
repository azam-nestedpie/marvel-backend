<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\Setting;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\AuthenticatesApiRequests;
use Tests\TestCase;

class SettingControllerTest extends TestCase
{
    use AuthenticatesApiRequests, LazilyRefreshDatabase;

    public function test_index_exposes_only_public_setting_groups(): void
    {
        Setting::setValue('contact.phone', '+100 200 300', group: 'contact');
        Setting::setValue('social.links', ['instagram' => 'https://instagram.com/marvel'], group: 'social');
        Setting::setValue('mail.admin_address', 'ops@example.com', group: 'mail');

        $this->getJson(route('api.v1.settings.index'))
            ->assertOk()
            ->assertExactJson(['data' => [
                'contact.phone' => '+100 200 300',
                'social.links' => ['instagram' => 'https://instagram.com/marvel'],
            ]]);
    }

    public function test_index_returns_an_empty_object_when_nothing_is_configured(): void
    {
        $this->getJson(route('api.v1.settings.index'))
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }
}

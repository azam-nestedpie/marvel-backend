<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\NewsletterSubscriber;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\AuthenticatesApiRequests;
use Tests\TestCase;

class NewsletterSubscriptionControllerTest extends TestCase
{
    use AuthenticatesApiRequests, LazilyRefreshDatabase;

    public function test_new_email_is_subscribed_and_returns_202(): void
    {
        $this->postJson(route('api.v1.newsletter-subscriptions.store'), ['email' => 'Reader@Example.com'])
            ->assertAccepted();

        $subscriber = NewsletterSubscriber::sole();
        $this->assertSame('reader@example.com', $subscriber->email);
        $this->assertSame(64, strlen($subscriber->token));
    }

    public function test_existing_subscriber_gets_the_same_response_without_a_duplicate(): void
    {
        $existing = NewsletterSubscriber::factory()->create(['email' => 'reader@example.com']);

        $this->postJson(route('api.v1.newsletter-subscriptions.store'), ['email' => 'reader@example.com'])
            ->assertAccepted()
            ->assertJsonPath('message', 'Thank you for subscribing to Marvel Creative Tech Hub updates.');

        $this->assertDatabaseCount('newsletter_subscribers', 1);
        $this->assertSame($existing->token, $existing->fresh()->token);
    }

    public function test_unsubscribed_email_is_resubscribed(): void
    {
        $subscriber = NewsletterSubscriber::factory()->unsubscribed()->create(['email' => 'reader@example.com']);

        $this->postJson(route('api.v1.newsletter-subscriptions.store'), ['email' => 'reader@example.com'])->assertAccepted();

        $this->assertNull($subscriber->fresh()->unsubscribed_at);
    }

    public function test_returns_422_for_invalid_email(): void
    {
        $this->postJson(route('api.v1.newsletter-subscriptions.store'), ['email' => 'nope'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\StoreNewsletterSubscriptionRequest;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class NewsletterSubscriptionController extends ApiController
{
    /**
     * Always responds the same way, whether or not the email was already
     * subscribed, so the endpoint cannot be used to discover subscribers.
     */
    public function store(StoreNewsletterSubscriptionRequest $request): JsonResponse
    {
        $subscriber = NewsletterSubscriber::firstOrNew(['email' => $request->validated('email')]);

        if (! $subscriber->exists || $subscriber->unsubscribed_at !== null) {
            $subscriber->fill([
                'name' => $request->validated('name') ?? $subscriber->name,
                'unsubscribed_at' => null,
                'ip_address' => $request->ip(),
            ])->save();

            Log::channel('submissions')->info('Newsletter subscription received.', [
                'newsletter_subscriber_id' => $subscriber->id,
                'resubscribed' => $subscriber->wasRecentlyCreated === false,
            ]);
        }

        return response()->json([
            'message' => 'Thank you for subscribing to Marvel Creative Tech Hub updates.',
        ], 202);
    }
}

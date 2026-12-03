<?php

namespace App\Http\Controllers\Admin;

use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Newsletter subscribers: list, remove and export.
 *
 * @extends ResourceController<NewsletterSubscriber>
 */
class NewsletterSubscriberController extends ResourceController
{
    protected function model(): string
    {
        return NewsletterSubscriber::class;
    }

    protected function rules(Request $request, ?Model $model): array
    {
        return [];
    }

    protected function searchable(): array
    {
        return ['email', 'name'];
    }

    /**
     * CSV of active (confirmed, not unsubscribed) subscribers, streamed in chunks.
     */
    public function export(Request $request): StreamedResponse
    {
        $this->audit($request, 'exported', new NewsletterSubscriber);

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['email', 'name', 'subscribed_at']);

            NewsletterSubscriber::query()
                ->whereNull('unsubscribed_at')
                ->orderBy('id')
                ->lazyById(500)
                ->each(fn (NewsletterSubscriber $subscriber) => fputcsv($handle, [
                    self::csvSafe($subscriber->email),
                    self::csvSafe($subscriber->name),
                    $subscriber->created_at?->toDateTimeString(),
                ]));

            fclose($handle);
        }, 'newsletter-subscribers-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * Neutralise spreadsheet formula injection (values starting with = + - @).
     */
    private static function csvSafe(?string $value): ?string
    {
        return $value !== null && preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}

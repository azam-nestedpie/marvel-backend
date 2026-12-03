<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InquiryStatus;
use App\Enums\PostStatus;
use App\Enums\ProjectRequestStatus;
use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Inquiry;
use App\Models\NewsletterSubscriber;
use App\Models\Post;
use App\Models\Project;
use App\Models\ProjectRequest;
use App\Models\Service;
use App\Models\StudentRegistration;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    private const TREND_DAYS = 30;

    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => [
            'stats' => $this->stats(),
            'submissions_trend' => $this->submissionsTrend(),
            'project_requests_by_status' => $this->projectRequestsByStatus(),
            'recent' => $this->recentSubmissions(),
        ]]);
    }

    /**
     * @return array<string, int>
     */
    private function stats(): array
    {
        return [
            'new_inquiries' => Inquiry::where('status', InquiryStatus::New)->count(),
            'open_project_requests' => ProjectRequest::open()->count(),
            'pending_registrations' => StudentRegistration::where('status', RegistrationStatus::Pending)->count(),
            'active_subscribers' => NewsletterSubscriber::whereNull('unsubscribed_at')->count(),
            'published_projects' => Project::published()->count(),
            'published_posts' => Post::where('status', PostStatus::Published)->count(),
            'active_services' => Service::active()->count(),
            'published_courses' => Course::published()->count(),
        ];
    }

    /**
     * Daily count of all public submissions over the last 30 days (zero-filled).
     *
     * @return list<array{date: string, inquiries: int, project_requests: int, registrations: int, total: int}>
     */
    private function submissionsTrend(): array
    {
        $since = today()->subDays(self::TREND_DAYS - 1);

        $daily = fn (string $model): Collection => $model::query()
            ->where('created_at', '>=', $since)
            ->get(['created_at'])
            ->countBy(fn (Model $row): string => $row->created_at->toDateString());

        $inquiries = $daily(Inquiry::class);
        $requests = $daily(ProjectRequest::class);
        $registrations = $daily(StudentRegistration::class);

        return collect(range(0, self::TREND_DAYS - 1))
            ->map(function (int $offset) use ($since, $inquiries, $requests, $registrations): array {
                $date = $since->copy()->addDays($offset)->toDateString();
                $counts = [
                    'inquiries' => $inquiries->get($date, 0),
                    'project_requests' => $requests->get($date, 0),
                    'registrations' => $registrations->get($date, 0),
                ];

                return ['date' => $date, ...$counts, 'total' => array_sum($counts)];
            })
            ->all();
    }

    /**
     * @return list<array{status: string, label: string, count: int}>
     */
    private function projectRequestsByStatus(): array
    {
        $counts = ProjectRequest::query()
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return collect(ProjectRequestStatus::cases())
            ->map(fn (ProjectRequestStatus $status): array => [
                'status' => $status->value,
                'label' => $status->label(),
                'count' => (int) $counts->get($status->value, 0),
            ])
            ->all();
    }

    /**
     * Latest submissions of every kind, newest first.
     *
     * @return list<array{type: string, id: int, title: string, name: string, status: string, created_at: string}>
     */
    private function recentSubmissions(): array
    {
        $inquiries = Inquiry::latest()->limit(8)->get(['id', 'name', 'subject', 'status', 'created_at'])
            ->map(fn (Inquiry $inquiry): array => $this->recentRow('inquiry', $inquiry->id, $inquiry->subject, $inquiry->name, $inquiry->status->value, $inquiry->created_at));

        $requests = ProjectRequest::latest()->limit(8)->get(['id', 'name', 'project_title', 'status', 'created_at'])
            ->map(fn (ProjectRequest $request): array => $this->recentRow('project_request', $request->id, $request->project_title, $request->name, $request->status->value, $request->created_at));

        $registrations = StudentRegistration::with('course:id,title')->latest()->limit(8)->get(['id', 'course_id', 'full_name', 'status', 'created_at'])
            ->map(fn (StudentRegistration $registration): array => $this->recentRow('registration', $registration->id, $registration->course?->title ?? 'Course registration', $registration->full_name, $registration->status->value, $registration->created_at));

        return $inquiries->concat($requests)->concat($registrations)
            ->sortByDesc('created_at')
            ->take(8)
            ->values()
            ->all();
    }

    /**
     * @return array{type: string, id: int, title: string, name: string, status: string, created_at: string}
     */
    private function recentRow(string $type, int $id, string $title, string $name, string $status, Carbon $createdAt): array
    {
        return [
            'type' => $type,
            'id' => $id,
            'title' => $title,
            'name' => $name,
            'status' => $status,
            'created_at' => $createdAt->toIso8601String(),
        ];
    }
}

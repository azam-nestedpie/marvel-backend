<?php

namespace Database\Seeders;

use App\Enums\InquiryStatus;
use App\Enums\PostStatus;
use App\Enums\ProjectRequestStatus;
use App\Enums\RegistrationStatus;
use App\Models\Course;
use App\Models\CourseBatch;
use App\Models\Department;
use App\Models\Faq;
use App\Models\Inquiry;
use App\Models\NewsletterSubscriber;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Project;
use App\Models\ProjectRequest;
use App\Models\Service;
use App\Models\StudentRegistration;
use App\Models\Tag;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\ContentCache;
use Illuminate\Database\Seeder;

/**
 * Realistic sample content and submissions for demos and local development:
 *   php artisan db:seed --class=DemoSeeder
 *
 * Never run in production: it creates fake submissions and a known staff login.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoSeeder refuses to run in production.');

            return;
        }

        $this->call(DatabaseSeeder::class);

        // Local demo logins only (this seeder refuses to run in production).
        User::factory()->superAdmin()->withoutTwoFactor()->create(['name' => 'Demo Super Admin', 'email' => 'admin@example.com']);
        $editor = User::factory()->create(['name' => 'Amara Okafor', 'email' => 'editor@example.com']);
        $staff = User::all();

        $departments = Department::all();
        $services = Service::all();

        Project::factory()->count(9)->recycle($departments)->create()
            ->each(fn (Project $project) => $project->services()->attach($services->where('department_id', $project->department_id)->random(min(2, $services->where('department_id', $project->department_id)->count()))));
        Project::query()->inRandomOrder()->limit(3)->update(['is_featured' => true]);

        $courses = collect([
            ['title' => 'Computer Appreciation', 'category' => 'Computer Basics', 'fee' => 40],
            ['title' => 'Microsoft Office Mastery', 'category' => 'Office Productivity', 'fee' => 75],
            ['title' => 'Graphic Design with Canva & Photoshop', 'category' => 'Design', 'fee' => 120],
            ['title' => 'AI for Everyday Work', 'category' => 'AI', 'fee' => 90],
            ['title' => 'Digital Entrepreneurship', 'category' => 'Business', 'fee' => 60],
        ])->map(fn (array $course) => Course::factory()->create([...$course, 'currency' => config('marvel.currency')]));

        $courses->each(fn (Course $course) => CourseBatch::factory()->count(2)->for($course)->create());

        $categories = collect(['AI & Automation', 'Web Development', 'Branding', 'Business Growth'])
            ->map(fn (string $name, int $index) => PostCategory::factory()->create(['name' => $name, 'sort_order' => $index]));
        $tags = Tag::factory()->count(8)->create();
        Post::factory()->count(10)->recycle($staff)->recycle($categories)->create()
            ->each(fn (Post $post) => $post->tags()->attach($tags->random(2)));
        Post::factory()->count(2)->draft()->recycle($staff)->recycle($categories)->create();

        Faq::factory()->count(8)->recycle($departments)->create();
        Testimonial::factory()->count(6)->create();
        TeamMember::factory()->count(6)->recycle($departments)->create();
        NewsletterSubscriber::factory()->count(42)->create();

        // Submissions spread over the last month so the dashboard has a trend.
        foreach (range(0, 29) as $daysAgo) {
            $createdAt = now()->subDays($daysAgo)->setTime(random_int(8, 19), random_int(0, 59));

            Inquiry::factory()->count(random_int(0, 3))->recycle($departments)->create([
                'created_at' => $createdAt,
                'status' => $daysAgo < 4 ? InquiryStatus::New : fake()->randomElement([InquiryStatus::Read, InquiryStatus::Replied, InquiryStatus::Archived]),
            ]);

            ProjectRequest::factory()->count(random_int(0, 2))->recycle($services)->create([
                'created_at' => $createdAt,
                'service_id' => $services->random()->id,
                'status' => $daysAgo < 3 ? ProjectRequestStatus::New : fake()->randomElement(ProjectRequestStatus::cases()),
                'assigned_to' => fake()->boolean(60) ? $editor->id : null,
            ]);

            StudentRegistration::factory()->count(random_int(0, 2))->create([
                'created_at' => $createdAt,
                'course_id' => $courses->random()->id,
                'status' => $daysAgo < 5 ? RegistrationStatus::Pending : fake()->randomElement(RegistrationStatus::cases()),
            ]);
        }

        Post::query()->where('status', PostStatus::Published)->whereNull('published_at')->update(['published_at' => now()]);

        ContentCache::flush();

        $this->command?->info('Demo data ready. Sign in at /admin with admin@example.com (Super Admin: you will be asked to set up two-factor authentication) or editor@example.com. Password for both: "password".');
    }
}

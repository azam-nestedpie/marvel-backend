<?php

namespace Tests\Feature;

use App\Enums\ProjectRequestStatus;
use App\Models\Attachment;
use App\Models\Course;
use App\Models\CourseBatch;
use App\Models\Department;
use App\Models\Faq;
use App\Models\Inquiry;
use App\Models\NewsletterSubscriber;
use App\Models\Post;
use App\Models\Product;
use App\Models\Project;
use App\Models\ProjectRequest;
use App\Models\Service;
use App\Models\Setting;
use App\Models\StudentRegistration;
use App\Models\Tag;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DepartmentSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ModelsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{class-string<Model>}>
     */
    public static function modelProvider(): array
    {
        return collect([
            User::class, Department::class, Service::class, Project::class, Product::class, Course::class,
            CourseBatch::class, StudentRegistration::class, Inquiry::class, ProjectRequest::class,
            Attachment::class, Post::class, Tag::class, Faq::class, Testimonial::class, TeamMember::class,
            NewsletterSubscriber::class, Setting::class,
        ])->mapWithKeys(fn (string $class): array => [class_basename($class) => [$class]])->all();
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    #[DataProvider('modelProvider')]
    public function test_factory_creates_a_persisted_model(string $modelClass): void
    {
        $model = $modelClass::factory()->create();

        $this->assertModelExists($model);
    }

    public function test_slug_is_generated_from_name_and_kept_unique(): void
    {
        $first = Department::factory()->create(['name' => 'Web & Software Development']);
        $second = Department::factory()->create(['name' => 'Web & Software Development']);

        $this->assertSame('web-software-development', $first->slug);
        $this->assertSame('web-software-development-2', $second->slug);
    }

    public function test_slug_stays_unique_against_soft_deleted_rows(): void
    {
        Post::factory()->create(['title' => 'Hello World'])->delete();

        $this->assertSame('hello-world-2', Post::factory()->create(['title' => 'Hello World'])->slug);
    }

    public function test_submissions_receive_a_prefixed_reference(): void
    {
        $registration = StudentRegistration::factory()->create();
        $request = ProjectRequest::factory()->create();

        $this->assertMatchesRegularExpression('/^REG-\d{2}-[A-Z0-9]{6}$/', $registration->reference);
        $this->assertMatchesRegularExpression('/^PRJ-\d{2}-[A-Z0-9]{6}$/', $request->reference);
    }

    public function test_project_request_open_scope_excludes_closed_requests(): void
    {
        $open = ProjectRequest::factory()->create();
        ProjectRequest::factory()->create(['status' => ProjectRequestStatus::Declined]);

        $this->assertEquals([$open->id], ProjectRequest::open()->pluck('id')->all());
    }

    public function test_post_published_scope_hides_drafts_and_future_posts(): void
    {
        $live = Post::factory()->create();
        Post::factory()->draft()->create();
        Post::factory()->scheduled()->create();

        $this->assertEquals([$live->id], Post::published()->pluck('id')->all());
    }

    public function test_relationships_are_wired_correctly(): void
    {
        $service = Service::factory()->create();
        $project = Project::factory()->for($service->department)->create();
        $project->services()->attach($service);

        $batch = CourseBatch::factory()->create();
        $registration = StudentRegistration::factory()->for($batch->course)->for($batch, 'batch')->create();

        $post = Post::factory()->hasAttached(Tag::factory()->count(2))->create();

        $this->assertTrue($service->department->projects->contains($project));
        $this->assertTrue($service->projects->contains($project));
        $this->assertTrue($batch->registrations->contains($registration));
        $this->assertCount(2, $post->tags);
        $this->assertTrue($post->author->posts->contains($post));
    }

    public function test_deleting_an_attachment_removes_the_stored_file(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('attachments/brief.pdf', 'content');

        $attachment = Attachment::factory()->create(['path' => 'attachments/brief.pdf']);
        $attachment->delete();

        Storage::disk('local')->assertMissing('attachments/brief.pdf');
    }

    public function test_settings_are_typed_and_cache_is_refreshed_on_change(): void
    {
        Setting::setValue('contact.phone', '+100');
        Setting::setValue('maintenance', true, 'boolean');
        Setting::setValue('socials', ['x' => 'https://x.com/marvel']);

        $this->assertSame('+100', Setting::getValue('contact.phone'));
        $this->assertTrue(Setting::getValue('maintenance'));
        $this->assertSame(['x' => 'https://x.com/marvel'], Setting::getValue('socials'));

        Setting::setValue('contact.phone', '+200');

        $this->assertSame('+200', Setting::getValue('contact.phone'));
        $this->assertSame('fallback', Setting::getValue('missing', 'fallback'));
    }

    public function test_database_seeder_creates_departments_services_and_flagship_product(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DepartmentSeeder::class);

        $this->assertSame(8, Department::count());
        $this->assertSame(45, Service::count());
        $this->assertTrue(Product::where('slug', 'marvel-business-manager')->exists());
        $this->assertDatabaseEmpty('users');
        $this->assertTrue(Role::where('name', 'super-admin')->exists());
    }
}

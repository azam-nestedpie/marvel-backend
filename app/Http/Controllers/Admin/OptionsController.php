<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BatchStatus;
use App\Enums\CourseLevel;
use App\Enums\DeliveryMode;
use App\Enums\InquiryStatus;
use App\Enums\PaymentStatus;
use App\Enums\PostStatus;
use App\Enums\Priority;
use App\Enums\ProductStatus;
use App\Enums\ProjectRequestStatus;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Department;
use App\Models\PostCategory;
use App\Models\Project;
use App\Models\Service;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Everything the admin forms need for dropdowns, in one request:
 * related records (id + name) and every enum with its labels.
 */
class OptionsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => [
            'departments' => Department::orderBy('sort_order')->get(['id', 'name']),
            'services' => Service::orderBy('name')->get(['id', 'name', 'department_id']),
            'projects' => Project::orderBy('title')->get(['id', 'title as name']),
            'courses' => Course::orderBy('title')->get(['id', 'title as name']),
            'post_categories' => PostCategory::orderBy('sort_order')->get(['id', 'name']),
            'tags' => Tag::orderBy('name')->pluck('name'),
            'users' => User::active()->staff()->orderBy('name')->get(['id', 'name']),
            'roles' => SpatieRole::query()->orderBy('id')->pluck('name')->map(fn (string $name): array => ['id' => $name, 'name' => Role::tryFrom($name)?->label() ?? Str::headline($name)]),
            'currency' => config('marvel.currency'),
            'invitation_expiry_hours' => config('marvel.auth.invitation_expiry_hours'),
            'enums' => [
                'product_status' => $this->enumOptions(ProductStatus::cases()),
                'course_level' => $this->enumOptions(CourseLevel::cases()),
                'delivery_mode' => $this->enumOptions(DeliveryMode::cases()),
                'batch_status' => $this->enumOptions(BatchStatus::cases()),
                'registration_status' => $this->enumOptions(RegistrationStatus::cases()),
                'payment_status' => $this->enumOptions(PaymentStatus::cases()),
                'inquiry_status' => $this->enumOptions(InquiryStatus::cases()),
                'project_request_status' => $this->enumOptions(ProjectRequestStatus::cases()),
                'priority' => $this->enumOptions(Priority::cases()),
                'post_status' => $this->enumOptions(PostStatus::cases()),
            ],
        ]]);
    }

    /**
     * @param  list<\BackedEnum>  $cases
     * @return list<array{value: string, label: string}>
     */
    private function enumOptions(array $cases): array
    {
        return array_map(fn ($case): array => ['value' => $case->value, 'label' => $case->label()], $cases);
    }
}

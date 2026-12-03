<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CourseLevel;
use App\Enums\DeliveryMode;
use App\Models\Course;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Digital Academy courses.
 *
 * @extends ResourceController<Course>
 */
class CourseController extends ResourceController
{
    protected function model(): string
    {
        return Course::class;
    }

    protected function rules(Request $request, ?Model $model): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => $this->slugRules('courses', $model),
            'category' => ['nullable', 'string', 'max:100'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:50000'],
            'curriculum' => ['nullable', 'array', 'max:60'],
            'curriculum.*' => ['string', 'max:255'],
            'requirements' => ['nullable', 'array', 'max:20'],
            'requirements.*' => ['string', 'max:255'],
            'level' => ['required', Rule::enum(CourseLevel::class)],
            'delivery_mode' => ['required', Rule::enum(DeliveryMode::class)],
            'duration' => ['nullable', 'string', 'max:50'],
            'fee' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
            'cover_image' => $this->mediaRules(),
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_featured' => ['boolean'],
            'is_published' => ['boolean'],
            ...$this->seoRules(),
        ];
    }

    protected function prepare(array $data, Request $request, ?Model $model): array
    {
        if (isset($data['currency'])) {
            $data['currency'] = strtoupper($data['currency']);
        }

        return $data;
    }

    protected function searchable(): array
    {
        return ['title', 'category'];
    }

    protected function detailRelations(): array
    {
        return ['batches'];
    }

    protected function customizeListQuery(Builder $query, Request $request): void
    {
        $query->withCount(['registrations', 'batches']);
    }

    protected function filterable(): array
    {
        return ['level', 'delivery_mode', 'is_published', 'category'];
    }

    protected function sortable(): array
    {
        return ['id', 'title', 'fee', 'sort_order', 'created_at'];
    }
}

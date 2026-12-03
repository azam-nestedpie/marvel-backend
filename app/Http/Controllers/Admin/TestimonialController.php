<?php

namespace App\Http\Controllers\Admin;

use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * @extends ResourceController<Testimonial>
 */
class TestimonialController extends ResourceController
{
    protected function model(): string
    {
        return Testimonial::class;
    }

    protected function rules(Request $request, ?Model $model): array
    {
        return [
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')],
            'author_name' => ['required', 'string', 'max:150'],
            'author_title' => ['nullable', 'string', 'max:150'],
            'company' => ['nullable', 'string', 'max:150'],
            'avatar' => $this->mediaRules(),
            'quote' => ['required', 'string', 'max:2000'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_published' => ['boolean'],
        ];
    }

    protected function searchable(): array
    {
        return ['author_name', 'company', 'quote'];
    }

    protected function filterable(): array
    {
        return ['is_published', 'department_id'];
    }

    protected function sortable(): array
    {
        return ['id', 'author_name', 'rating', 'sort_order', 'created_at'];
    }
}

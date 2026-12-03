<?php

namespace App\Http\Controllers\Admin;

use App\Models\Department;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * @extends ResourceController<Department>
 */
class DepartmentController extends ResourceController
{
    protected function model(): string
    {
        return Department::class;
    }

    protected function rules(Request $request, ?Model $model): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => $this->slugRules('departments', $model),
            'tagline' => ['nullable', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:50000'],
            'icon' => ['nullable', 'string', 'max:100'],
            'image' => $this->mediaRules(),
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['boolean'],
            ...$this->seoRules(),
        ];
    }

    protected function filterable(): array
    {
        return ['is_active'];
    }

    protected function sortable(): array
    {
        return ['id', 'name', 'sort_order', 'created_at'];
    }

    protected function defaultSort(): string
    {
        return 'sort_order';
    }

    protected function customizeListQuery(Builder $query, Request $request): void
    {
        $query->withCount('services');
    }
}

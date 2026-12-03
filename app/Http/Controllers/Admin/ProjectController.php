<?php

namespace App\Http\Controllers\Admin;

use App\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Portfolio projects.
 *
 * @extends ResourceController<Project>
 */
class ProjectController extends ResourceController
{
    protected function model(): string
    {
        return Project::class;
    }

    protected function rules(Request $request, ?Model $model): array
    {
        return [
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => ['integer', Rule::exists('services', 'id')],
            'title' => ['required', 'string', 'max:200'],
            'slug' => $this->slugRules('projects', $model),
            'client_name' => ['nullable', 'string', 'max:150'],
            'industry' => ['nullable', 'string', 'max:100'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'body' => ['nullable', 'string', 'max:100000'],
            'cover_image' => $this->mediaRules(),
            'gallery' => ['nullable', 'array', 'max:20'],
            'gallery.*' => $this->mediaRules(),
            'technologies' => ['nullable', 'array', 'max:30'],
            'technologies.*' => ['string', 'max:50'],
            'project_url' => ['nullable', 'url:http,https', 'max:255'],
            'completed_on' => ['nullable', 'date'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_featured' => ['boolean'],
            'is_published' => ['boolean'],
            ...$this->seoRules(),
        ];
    }

    protected function prepare(array $data, Request $request, ?Model $model): array
    {
        return Arr::except($data, ['service_ids']);
    }

    protected function afterSave(Model $model, array $validated): void
    {
        if (array_key_exists('service_ids', $validated)) {
            $model->services()->sync($validated['service_ids'] ?? []);
        }
    }

    protected function searchable(): array
    {
        return ['title', 'client_name'];
    }

    protected function listRelations(): array
    {
        return ['department:id,name'];
    }

    protected function detailRelations(): array
    {
        return ['department:id,name', 'services:id,name'];
    }

    protected function filterable(): array
    {
        return ['department_id', 'is_published', 'is_featured'];
    }

    protected function sortable(): array
    {
        return ['id', 'title', 'completed_on', 'sort_order', 'created_at'];
    }
}

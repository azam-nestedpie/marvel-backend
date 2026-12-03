<?php

namespace App\Http\Controllers\Admin;

use App\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * @extends ResourceController<Service>
 */
class ServiceController extends ResourceController
{
    protected function model(): string
    {
        return Service::class;
    }

    protected function rules(Request $request, ?Model $model): array
    {
        return [
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')],
            'name' => ['required', 'string', 'max:150'],
            'slug' => $this->slugRules('services', $model),
            'summary' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:50000'],
            'features' => ['nullable', 'array', 'max:30'],
            'features.*' => ['string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:100'],
            'image' => $this->mediaRules(),
            'starting_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
            ...$this->seoRules(),
        ];
    }

    protected function listRelations(): array
    {
        return ['department:id,name'];
    }

    protected function filterable(): array
    {
        return ['department_id', 'is_active', 'is_featured'];
    }

    protected function sortable(): array
    {
        return ['id', 'name', 'sort_order', 'created_at'];
    }

    protected function defaultSort(): string
    {
        return 'sort_order';
    }
}

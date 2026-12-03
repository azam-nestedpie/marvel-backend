<?php

namespace App\Http\Controllers\Admin;

use App\Models\PostCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * @extends ResourceController<PostCategory>
 */
class PostCategoryController extends ResourceController
{
    protected function model(): string
    {
        return PostCategory::class;
    }

    protected function rules(Request $request, ?Model $model): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => $this->slugRules('post_categories', $model),
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    protected function customizeListQuery(Builder $query, Request $request): void
    {
        $query->withCount('posts');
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

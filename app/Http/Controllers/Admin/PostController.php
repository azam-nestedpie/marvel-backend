<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Blog posts. Tags are given by name and created on the fly.
 *
 * @extends ResourceController<Post>
 */
class PostController extends ResourceController
{
    protected function model(): string
    {
        return Post::class;
    }

    protected function rules(Request $request, ?Model $model): array
    {
        return [
            'post_category_id' => ['nullable', 'integer', Rule::exists('post_categories', 'id')],
            'title' => ['required', 'string', 'max:200'],
            'slug' => $this->slugRules('posts', $model),
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'body' => ['required', 'string', 'max:200000'],
            'cover_image' => $this->mediaRules(),
            'status' => ['required', Rule::enum(PostStatus::class)],
            'published_at' => [Rule::requiredIf($request->input('status') === PostStatus::Scheduled->value), 'nullable', 'date'],
            'is_featured' => ['boolean'],
            'tags' => ['nullable', 'array', 'max:15'],
            'tags.*' => ['string', 'max:60'],
            ...$this->seoRules(),
        ];
    }

    /**
     * Sets the author on creation, stamps publish time and estimates reading time.
     */
    protected function prepare(array $data, Request $request, ?Model $model): array
    {
        $data = Arr::except($data, ['tags']);

        if ($model === null) {
            $data['author_id'] = $request->user()->id;
        }

        if (($data['status'] ?? null) === PostStatus::Published->value && empty($data['published_at'])) {
            $data['published_at'] = $model?->published_at ?? now();
        }

        if (isset($data['body'])) {
            $data['reading_minutes'] = max(1, (int) ceil(str_word_count(strip_tags($data['body'])) / 200));
        }

        return $data;
    }

    protected function afterSave(Model $model, array $validated): void
    {
        if (! array_key_exists('tags', $validated)) {
            return;
        }

        $tagIds = collect($validated['tags'] ?? [])
            ->map(fn (string $name): string => trim($name))
            ->filter()
            ->unique(fn (string $name): string => Str::lower($name))
            ->map(fn (string $name): int => Tag::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id);

        $model->tags()->sync($tagIds->all());
    }

    protected function searchable(): array
    {
        return ['title', 'excerpt'];
    }

    protected function listRelations(): array
    {
        return ['author:id,name', 'category:id,name'];
    }

    protected function detailRelations(): array
    {
        return ['author:id,name', 'category:id,name', 'tags:id,name,slug'];
    }

    protected function filterable(): array
    {
        return ['status', 'post_category_id', 'is_featured'];
    }

    protected function sortable(): array
    {
        return ['id', 'title', 'published_at', 'created_at'];
    }
}

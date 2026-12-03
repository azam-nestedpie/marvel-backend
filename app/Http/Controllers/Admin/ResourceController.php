<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\AdminResource;
use App\Support\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Shared CRUD behaviour for admin panel resources. Each subclass declares its
 * model, validation rules and which columns can be searched, filtered and sorted.
 *
 * @template TModel of Model
 */
abstract class ResourceController extends Controller
{
    /**
     * @return class-string<TModel>
     */
    abstract protected function model(): string;

    /**
     * Validation rules for create (when $model is null) and update.
     *
     * @param  TModel|null  $model
     * @return array<string, mixed>
     */
    abstract protected function rules(Request $request, ?Model $model): array;

    /**
     * Columns matched by the ?search= parameter.
     *
     * @return list<string>
     */
    protected function searchable(): array
    {
        return ['name'];
    }

    /**
     * Columns that can be filtered with exact values, e.g. ?filter[status]=new.
     *
     * @return list<string>
     */
    protected function filterable(): array
    {
        return [];
    }

    /**
     * Columns the list can be sorted by, e.g. ?sort=-created_at.
     *
     * @return list<string>
     */
    protected function sortable(): array
    {
        return ['id', 'created_at', 'updated_at'];
    }

    protected function defaultSort(): string
    {
        return '-created_at';
    }

    /**
     * Relations eager loaded on list pages.
     *
     * @return list<string>
     */
    protected function listRelations(): array
    {
        return [];
    }

    /**
     * Relations eager loaded on the detail/edit page.
     *
     * @return list<string>
     */
    protected function detailRelations(): array
    {
        return $this->listRelations();
    }

    /**
     * Extra list-page query work, e.g. relation counts or custom filters.
     *
     * @param  Builder<TModel>  $query
     */
    protected function customizeListQuery(Builder $query, Request $request): void
    {
        //
    }

    /**
     * Adjust validated data before it is saved (e.g. drop pivot fields, set audit columns).
     *
     * @param  array<string, mixed>  $data
     * @param  TModel|null  $model
     * @return array<string, mixed>
     */
    protected function prepare(array $data, Request $request, ?Model $model): array
    {
        return $data;
    }

    /**
     * Runs inside the save transaction, e.g. to sync many-to-many relations.
     *
     * @param  TModel  $model
     * @param  array<string, mixed>  $validated
     */
    protected function afterSave(Model $model, array $validated): void
    {
        //
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'filter' => ['nullable', 'array'],
        ]);

        $query = $this->model()::query()->with($this->listRelations());

        $this->customizeListQuery($query, $request);
        $this->applySearch($query, $request);
        $this->applyFilters($query, $request);
        $this->applySort($query, $request);

        return AdminResource::collection(
            $query->paginate($request->integer('per_page', 15))->withQueryString(),
        );
    }

    public function show(int $id): AdminResource
    {
        return AdminResource::make($this->findOrFail($id)->load($this->detailRelations()));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->rules($request, null));

        $model = DB::transaction(function () use ($validated, $request): Model {
            $model = $this->model()::create($this->prepare($validated, $request, null));
            $this->afterSave($model, $validated);

            return $model;
        });

        $this->audit($request, 'created', $model);

        return AdminResource::make($model->fresh($this->detailRelations()))
            ->response()
            ->setStatusCode(201);
    }

    public function update(Request $request, int $id): AdminResource
    {
        $model = $this->findOrFail($id);
        $validated = $request->validate($this->rules($request, $model));

        DB::transaction(function () use ($model, $validated, $request): void {
            $model->update($this->prepare($validated, $request, $model));
            $this->afterSave($model, $validated);
        });

        $this->audit($request, 'updated', $model, array_keys($model->getChanges()));

        return AdminResource::make($model->fresh($this->detailRelations()));
    }

    public function destroy(Request $request, int $id): Response
    {
        $model = $this->findOrFail($id);
        $model->delete();

        $this->audit($request, 'deleted', $model);

        return response()->noContent();
    }

    /**
     * Optional slug: generated from the name/title when left blank.
     * Soft-deleted rows still reserve their slug.
     *
     * @return list<mixed>
     */
    protected function slugRules(string $table, ?Model $model): array
    {
        return ['nullable', 'string', 'max:200', 'alpha_dash', Rule::unique($table, 'slug')->ignore($model?->getKey())];
    }

    /**
     * @return array<string, list<string>>
     */
    protected function seoRules(): array
    {
        return [
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:170'],
        ];
    }

    /**
     * A stored media path (from the upload endpoint) or an absolute URL.
     *
     * @return list<string>
     */
    protected function mediaRules(): array
    {
        return ['nullable', 'string', 'max:255', 'not_regex:/\.\./'];
    }

    /**
     * @return TModel
     */
    protected function findOrFail(int $id): Model
    {
        return $this->model()::query()->findOrFail($id);
    }

    /**
     * @param  Builder<TModel>  $query
     */
    protected function applySearch(Builder $query, Request $request): void
    {
        $term = trim((string) $request->input('search'));

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term): void {
            foreach ($this->searchable() as $column) {
                $query->orWhere($column, 'like', '%'.$term.'%');
            }
        });
    }

    /**
     * @param  Builder<TModel>  $query
     */
    protected function applyFilters(Builder $query, Request $request): void
    {
        foreach ((array) $request->input('filter', []) as $column => $value) {
            if (! in_array($column, $this->filterable(), true) || $value === null || $value === '') {
                continue;
            }

            $value = match ($value) {
                'true' => true,
                'false' => false,
                default => $value,
            };

            $query->where($column, $value);
        }
    }

    /**
     * @param  Builder<TModel>  $query
     */
    protected function applySort(Builder $query, Request $request): void
    {
        $sort = (string) $request->input('sort', $this->defaultSort());
        $column = ltrim($sort, '-');

        if (! in_array($column, $this->sortable(), true)) {
            $sort = $this->defaultSort();
            $column = ltrim($sort, '-');
        }

        $query->orderBy($column, str_starts_with($sort, '-') ? 'desc' : 'asc')->orderBy('id', 'desc');
    }

    /**
     * @param  list<string>  $changed
     */
    protected function audit(Request $request, string $action, Model $model, array $changed = []): void
    {
        $type = Str::headline(class_basename($model));
        $label = $model->getKey() ? "{$type} #{$model->getKey()}" : Str::plural($type);
        $changed = array_values(array_diff($changed, ['updated_at']));

        ActivityLogger::log(
            Str::snake(class_basename($model)).'.'.$action,
            ucfirst($action)." {$label}".($changed ? ' ('.implode(', ', $changed).')' : '').'.',
            $model->getKey() ? $model : null,
            $changed ? ['changed' => $changed] : [],
            $request->user(),
        );
    }
}

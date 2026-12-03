<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BatchStatus;
use App\Models\CourseBatch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Course intakes (cohorts).
 *
 * @extends ResourceController<CourseBatch>
 */
class CourseBatchController extends ResourceController
{
    protected function model(): string
    {
        return CourseBatch::class;
    }

    protected function rules(Request $request, ?Model $model): array
    {
        return [
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')],
            'name' => ['required', 'string', 'max:150'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'schedule' => ['nullable', 'string', 'max:255'],
            'venue' => ['nullable', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'status' => ['required', Rule::enum(BatchStatus::class)],
        ];
    }

    protected function listRelations(): array
    {
        return ['course:id,title'];
    }

    protected function customizeListQuery(Builder $query, Request $request): void
    {
        $query->withCount('registrations');
    }

    protected function filterable(): array
    {
        return ['course_id', 'status'];
    }

    protected function sortable(): array
    {
        return ['id', 'name', 'starts_on', 'created_at'];
    }

    protected function defaultSort(): string
    {
        return '-starts_on';
    }
}

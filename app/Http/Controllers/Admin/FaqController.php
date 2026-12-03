<?php

namespace App\Http\Controllers\Admin;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * @extends ResourceController<Faq>
 */
class FaqController extends ResourceController
{
    protected function model(): string
    {
        return Faq::class;
    }

    protected function rules(Request $request, ?Model $model): array
    {
        return [
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'group' => ['required', 'string', 'alpha_dash', 'max:50'],
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_published' => ['boolean'],
        ];
    }

    protected function searchable(): array
    {
        return ['question', 'answer'];
    }

    protected function listRelations(): array
    {
        return ['department:id,name'];
    }

    protected function filterable(): array
    {
        return ['group', 'department_id', 'is_published'];
    }

    protected function sortable(): array
    {
        return ['id', 'group', 'sort_order', 'created_at'];
    }

    protected function defaultSort(): string
    {
        return 'sort_order';
    }
}

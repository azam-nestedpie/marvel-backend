<?php

namespace App\Http\Controllers\Admin;

use App\Models\TeamMember;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * @extends ResourceController<TeamMember>
 */
class TeamMemberController extends ResourceController
{
    protected function model(): string
    {
        return TeamMember::class;
    }

    protected function rules(Request $request, ?Model $model): array
    {
        return [
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'name' => ['required', 'string', 'max:150'],
            'position' => ['required', 'string', 'max:150'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'photo' => $this->mediaRules(),
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'social_links' => ['nullable', 'array'],
            'social_links.*' => ['nullable', 'url:http,https', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_published' => ['boolean'],
        ];
    }

    protected function searchable(): array
    {
        return ['name', 'position'];
    }

    protected function listRelations(): array
    {
        return ['department:id,name'];
    }

    protected function filterable(): array
    {
        return ['department_id', 'is_published'];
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

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Enums\Priority;
use App\Enums\ProjectRequestStatus;
use App\Models\ProjectRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Inbox: client project requests. Staff manage the sales workflow fields.
 *
 * @extends ResourceController<ProjectRequest>
 */
class ProjectRequestController extends ResourceController
{
    protected function model(): string
    {
        return ProjectRequest::class;
    }

    protected function rules(Request $request, ?Model $model): array
    {
        return [
            'status' => ['required', Rule::enum(ProjectRequestStatus::class)],
            'priority' => ['required', Rule::enum(Priority::class)],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'quoted_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'currency' => ['nullable', 'required_with:quoted_amount', 'string', 'size:3', 'alpha'],
            'admin_notes' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /**
     * Quote fields are only changed by people with the finance permission;
     * for everyone else they are ignored (the admin app shows them read-only).
     */
    protected function prepare(array $data, Request $request, ?Model $model): array
    {
        if (! $request->user()->can(Permission::ManageFinance->value)) {
            $data = Arr::except($data, ['quoted_amount', 'currency']);
        }

        if (isset($data['currency'])) {
            $data['currency'] = strtoupper($data['currency']);
        }

        return $data;
    }

    protected function searchable(): array
    {
        return ['reference', 'name', 'email', 'company', 'project_title'];
    }

    protected function listRelations(): array
    {
        return ['service:id,name', 'assignee:id,name'];
    }

    protected function detailRelations(): array
    {
        return ['department:id,name', 'service:id,name', 'assignee:id,name', 'attachments'];
    }

    protected function filterable(): array
    {
        return ['status', 'priority', 'assigned_to', 'service_id', 'department_id'];
    }

    protected function sortable(): array
    {
        return ['id', 'created_at', 'priority', 'quoted_amount'];
    }
}

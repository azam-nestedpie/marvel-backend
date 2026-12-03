<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Inbox: contact form inquiries. Staff can only change workflow fields.
 *
 * @extends ResourceController<Inquiry>
 */
class InquiryController extends ResourceController
{
    protected function model(): string
    {
        return Inquiry::class;
    }

    protected function rules(Request $request, ?Model $model): array
    {
        return [
            'status' => ['required', Rule::enum(InquiryStatus::class)],
        ];
    }

    /**
     * Records who handled the inquiry, and when it was first marked as replied.
     */
    protected function prepare(array $data, Request $request, ?Model $model): array
    {
        $data['handled_by'] = $request->user()->id;

        if ($data['status'] === InquiryStatus::Replied->value && $model?->replied_at === null) {
            $data['replied_at'] = now();
        }

        return $data;
    }

    protected function searchable(): array
    {
        return ['name', 'email', 'company', 'subject'];
    }

    protected function listRelations(): array
    {
        return ['department:id,name'];
    }

    protected function detailRelations(): array
    {
        return ['department:id,name', 'handler:id,name'];
    }

    protected function filterable(): array
    {
        return ['status', 'department_id'];
    }
}

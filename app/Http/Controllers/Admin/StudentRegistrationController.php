<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Enums\Permission;
use App\Enums\RegistrationStatus;
use App\Models\StudentRegistration;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Inbox: Digital Academy registrations. Staff review, move between intakes and record payments.
 *
 * @extends ResourceController<StudentRegistration>
 */
class StudentRegistrationController extends ResourceController
{
    protected function model(): string
    {
        return StudentRegistration::class;
    }

    protected function rules(Request $request, ?Model $model): array
    {
        return [
            'status' => ['required', Rule::enum(RegistrationStatus::class)],
            'payment_status' => ['sometimes', 'required', Rule::enum(PaymentStatus::class)],
            'amount_paid' => ['sometimes', 'required', 'numeric', 'min:0', 'max:9999999999'],
            'course_batch_id' => ['nullable', 'integer', Rule::exists('course_batches', 'id')->where('course_id', $model?->course_id)],
            'admin_notes' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /**
     * Stamps the reviewer the first time a registration leaves "pending".
     */
    protected function prepare(array $data, Request $request, ?Model $model): array
    {
        // Payment fields are only changed by people with the finance permission.
        if (! $request->user()->can(Permission::ManageFinance->value)) {
            $data = Arr::except($data, ['payment_status', 'amount_paid']);
        }

        if ($data['status'] !== RegistrationStatus::Pending->value && $model?->reviewed_at === null) {
            $data['reviewed_by'] = $request->user()->id;
            $data['reviewed_at'] = now();
        }

        return $data;
    }

    protected function searchable(): array
    {
        return ['reference', 'full_name', 'email', 'phone'];
    }

    protected function listRelations(): array
    {
        return ['course:id,title', 'batch:id,name'];
    }

    protected function detailRelations(): array
    {
        return ['course:id,title', 'batch:id,name,starts_on', 'reviewer:id,name'];
    }

    protected function filterable(): array
    {
        return ['status', 'payment_status', 'course_id', 'course_batch_id'];
    }
}

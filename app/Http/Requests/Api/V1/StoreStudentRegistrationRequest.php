<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\DeliveryMode;
use App\Enums\RegistrationStatus;
use App\Models\CourseBatch;
use App\Models\StudentRegistration;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreStudentRegistrationRequest extends FormRequest
{
    /**
     * Public form: anyone may register.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')->where('is_published', true)->whereNull('deleted_at')],
            'course_batch_id' => ['nullable', 'integer'],
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'gender' => ['nullable', 'string', 'max:20'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'education_level' => ['nullable', 'string', 'max:100'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'preferred_mode' => ['nullable', Rule::enum(DeliveryMode::class)],
            'prior_experience' => ['nullable', 'string', 'max:2000'],
            'goals' => ['nullable', 'string', 'max:2000'],
            'how_heard' => ['nullable', 'string', 'max:100'],
            'consent' => ['accepted'],
        ];
    }

    /**
     * Cross-field checks: batch validity, capacity and duplicate registrations.
     *
     * Capacity is checked at validation time; two simultaneous registrations for
     * the last seat may both pass. Admins confirm seats when approving.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['course_id', 'course_batch_id', 'email'])) {
                    return;
                }

                $this->validateBatch($validator);
                $this->rejectDuplicateRegistration($validator);
            },
        ];
    }

    private function validateBatch(Validator $validator): void
    {
        if (! $this->filled('course_batch_id')) {
            return;
        }

        $batch = CourseBatch::query()
            ->whereKey($this->integer('course_batch_id'))
            ->where('course_id', $this->integer('course_id'))
            ->acceptingRegistrations()
            ->withCount(['registrations' => fn ($query) => $query->whereNotIn('status', [
                RegistrationStatus::Rejected,
                RegistrationStatus::Cancelled,
            ])])
            ->first();

        if ($batch === null) {
            $validator->errors()->add('course_batch_id', 'The selected intake is not open for registration.');

            return;
        }

        if ($batch->capacity !== null && $batch->registrations_count >= $batch->capacity) {
            $validator->errors()->add('course_batch_id', 'The selected intake is full. Please choose another one.');
        }
    }

    private function rejectDuplicateRegistration(Validator $validator): void
    {
        $alreadyRegistered = StudentRegistration::query()
            ->where('course_id', $this->integer('course_id'))
            ->where('email', $this->string('email')->lower()->value())
            ->whereIn('status', [RegistrationStatus::Pending, RegistrationStatus::Approved, RegistrationStatus::Enrolled])
            ->exists();

        if ($alreadyRegistered) {
            $validator->errors()->add('email', 'You have already registered for this course. We will contact you soon.');
        }
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('email')) {
            $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'consent.accepted' => 'Please agree to our privacy policy to complete your registration.',
        ];
    }
}

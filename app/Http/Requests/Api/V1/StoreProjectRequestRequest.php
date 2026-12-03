<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Service;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreProjectRequestRequest extends FormRequest
{
    /**
     * Public form: anyone may submit.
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
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'service_id' => ['nullable', 'integer', Rule::exists('services', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'company' => ['nullable', 'string', 'max:150'],
            'company_website' => ['nullable', 'url:http,https', 'max:255'],
            'project_title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'min:20', 'max:10000'],
            'budget_range' => ['nullable', 'string', 'max:50'],
            'timeline' => ['nullable', 'string', 'max:50'],
            'preferred_start_date' => ['nullable', 'date', 'after_or_equal:today'],
            'consent' => ['accepted'],
            'attachments' => ['nullable', 'array', 'max:'.config('marvel.uploads.max_files')],
            'attachments.*' => [
                'file',
                'mimes:'.implode(',', config('marvel.uploads.mimes')),
                'extensions:'.implode(',', config('marvel.uploads.mimes')),
                'max:'.config('marvel.uploads.max_kilobytes'),
            ],
        ];
    }

    /**
     * When both are given, the service must belong to the selected department.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['department_id', 'service_id'])
                    || ! $this->filled('department_id')
                    || ! $this->filled('service_id')) {
                    return;
                }

                $belongs = Service::whereKey($this->integer('service_id'))
                    ->where('department_id', $this->integer('department_id'))
                    ->exists();

                if (! $belongs) {
                    $validator->errors()->add('service_id', 'The selected service does not belong to the selected department.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'consent.accepted' => 'Please agree to our privacy policy so we can process your request.',
        ];
    }
}

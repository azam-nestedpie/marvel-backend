<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\Api\V1\StoreStudentRegistrationRequest;
use App\Models\StudentRegistration;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class StudentRegistrationController extends ApiController
{
    public function store(StoreStudentRegistrationRequest $request): JsonResponse
    {
        $registration = StudentRegistration::create([
            ...$request->safe()->except('consent'),
            'status' => RegistrationStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'amount_paid' => 0,
            'consented_at' => now(),
            'ip_address' => $request->ip(),
        ]);

        Log::channel('submissions')->info('Student registration received.', [
            'student_registration_id' => $registration->id,
            'reference' => $registration->reference,
            'course_id' => $registration->course_id,
            'course_batch_id' => $registration->course_batch_id,
        ]);

        return response()->json([
            'message' => 'Your registration has been received. We will contact you with the next steps.',
            'data' => ['reference' => $registration->reference],
        ], 201);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InquiryStatus;
use App\Enums\ProjectRequestStatus;
use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\ProjectRequest;
use App\Models\StudentRegistration;
use Illuminate\Http\JsonResponse;

/**
 * Unhandled submission counts for the sidebar badges (polled by the admin app).
 */
class InboxCountController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => [
            'inquiries' => Inquiry::where('status', InquiryStatus::New)->count(),
            'project-requests' => ProjectRequest::where('status', ProjectRequestStatus::New)->count(),
            'student-registrations' => StudentRegistration::where('status', RegistrationStatus::Pending)->count(),
        ]]);
    }
}

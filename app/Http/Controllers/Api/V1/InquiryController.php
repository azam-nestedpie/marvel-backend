<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\InquiryStatus;
use App\Http\Requests\Api\V1\StoreInquiryRequest;
use App\Models\Inquiry;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class InquiryController extends ApiController
{
    public function store(StoreInquiryRequest $request): JsonResponse
    {
        $inquiry = Inquiry::create([
            ...$request->safe()->except('source'),
            'source' => $request->validated('source') ?? 'contact_page',
            'status' => InquiryStatus::New,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
        ]);

        Log::channel('submissions')->info('Inquiry received.', [
            'inquiry_id' => $inquiry->id,
            'department_id' => $inquiry->department_id,
            'source' => $inquiry->source,
        ]);

        return response()->json([
            'message' => 'Thank you for contacting Marvel Creative Tech Hub. We will get back to you shortly.',
        ], 201);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Priority;
use App\Enums\ProjectRequestStatus;
use App\Http\Requests\Api\V1\StoreProjectRequestRequest;
use App\Models\ProjectRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProjectRequestController extends ApiController
{
    public function store(StoreProjectRequestRequest $request): JsonResponse
    {
        $directory = 'project-requests/'.now()->format('Y/m');

        try {
            $projectRequest = DB::transaction(function () use ($request, $directory): ProjectRequest {
                $projectRequest = ProjectRequest::create([
                    ...$request->safe()->except(['consent', 'attachments']),
                    'status' => ProjectRequestStatus::New,
                    'priority' => Priority::Normal,
                    'consented_at' => now(),
                    'ip_address' => $request->ip(),
                ]);

                $projectRequest->storeAttachments($request->file('attachments', []), $directory);

                return $projectRequest;
            });
        } catch (Throwable $exception) {
            $this->deleteOrphanedUploads($request->file('attachments', []), $directory);

            throw $exception;
        }

        Log::channel('submissions')->info('Project request received.', [
            'project_request_id' => $projectRequest->id,
            'reference' => $projectRequest->reference,
            'service_id' => $projectRequest->service_id,
            'attachments' => count($request->file('attachments', [])),
        ]);

        return response()->json([
            'message' => 'Your project request has been received. Our team will review it and contact you.',
            'data' => ['reference' => $projectRequest->reference],
        ], 201);
    }

    /**
     * Files are written before the transaction commits; remove them if it rolled back.
     *
     * @param  array<int, UploadedFile>  $files
     */
    private function deleteOrphanedUploads(array $files, string $directory): void
    {
        $disk = Storage::disk(config('marvel.uploads.disk'));

        foreach ($files as $file) {
            $disk->delete($directory.'/'.$file->hashName());
        }
    }
}

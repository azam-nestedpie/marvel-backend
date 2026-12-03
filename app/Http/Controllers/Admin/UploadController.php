<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLogger;
use App\Support\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Image uploads from the admin panel. Stored on the public disk under a random
 * name; the returned path is what gets saved on the model.
 */
class UploadController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $mimes = implode(',', config('marvel.admin_uploads.mimes'));

        $validated = $request->validate([
            'file' => ['required', 'file', 'image', "mimes:{$mimes}", "extensions:{$mimes}", 'max:'.config('marvel.admin_uploads.max_kilobytes')],
            'folder' => ['required', Rule::in(config('marvel.admin_uploads.folders'))],
        ]);

        $path = $request->file('file')->store($validated['folder'], 'public');

        ActivityLogger::log('media.uploaded', "Uploaded an image to {$validated['folder']}.", properties: ['path' => $path]);

        return response()->json(['data' => ['path' => $path, 'url' => Media::url($path)]], 201);
    }
}

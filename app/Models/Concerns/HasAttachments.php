<?php

namespace App\Models\Concerns;

use App\Models\Attachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\UploadedFile;

/**
 * @mixin Model
 */
trait HasAttachments
{
    /**
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * Store uploaded files on the private uploads disk under a random name
     * and record their metadata. The client-supplied name is kept for display only.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function storeAttachments(array $files, string $directory): void
    {
        $disk = config('marvel.uploads.disk');

        foreach ($files as $file) {
            $this->attachments()->create([
                'disk' => $disk,
                'path' => $file->store($directory, $disk),
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'size' => $file->getSize(),
            ]);
        }
    }
}

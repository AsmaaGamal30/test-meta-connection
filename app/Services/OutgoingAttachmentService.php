<?php

namespace App\Services;

use App\DataTransferObjects\OutgoingMessageData;
use App\Enums\AttachmentType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores an uploaded file and describes the message that will carry it.
 *
 * Meta fetches media from a public URL rather than accepting our bytes twice,
 * so the file lands on our own disk first and travels as a link.
 */
class OutgoingAttachmentService
{
    public function store(UploadedFile $file, ?string $replyToMid = null): OutgoingMessageData
    {
        $disk = config('meta.attachments_disk');
        $type = $this->typeFor($file);

        $path = $file->storeAs(
            config('meta.attachments_path').'/outgoing',
            Str::uuid().'.'.($file->extension() ?: $file->getClientOriginalExtension()),
            $disk,
        );

        return OutgoingMessageData::attachment(
            type: $type,
            url: Storage::disk($disk)->url($path),
            path: $path,
            disk: $disk,
            mimeType: $file->getMimeType(),
            size: $file->getSize(),
            replyToMid: $replyToMid,
        );
    }

    /**
     * Meta wants the attachment kind, not the MIME type. Anything that is not
     * playable media — a PDF, a spreadsheet — goes as a file.
     *
     * The type is guessed server-side rather than taken from the browser,
     * which reports a generic type for several media formats.
     */
    private function typeFor(UploadedFile $file): AttachmentType
    {
        return match (Str::before((string) $file->getMimeType(), '/')) {
            'image' => AttachmentType::Image,
            'video' => AttachmentType::Video,
            'audio' => AttachmentType::Audio,
            default => AttachmentType::File,
        };
    }
}

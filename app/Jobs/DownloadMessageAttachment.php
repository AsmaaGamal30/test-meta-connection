<?php

namespace App\Jobs;

use App\Models\MessageAttachment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DownloadMessageAttachment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 30;

    public function __construct(
        public readonly int $attachmentId
    ) {
    }

    public function handle(): void
    {
        $attachment = MessageAttachment::find($this->attachmentId);

        if (! $attachment || $attachment->is_downloaded) {
            return;
        }

        $response = Http::timeout(30)->get($attachment->original_url);

        if (! $response->successful()) {
            Log::warning('Failed to download message attachment', [
                'attachment_id' => $attachment->id,
                'status' => $response->status(),
            ]);

            return;
        }

        $disk = config('meta.attachments_disk');
        $extension = $this->guessExtension($response->header('Content-Type'), $attachment->original_url);
        $path = config('meta.attachments_path').'/'.Str::uuid().'.'.$extension;

        Storage::disk($disk)->put($path, $response->body());

        $attachment->update([
            'path' => $path,
            'disk' => $disk,
            'mime_type' => $response->header('Content-Type'),
            'size' => strlen($response->body()),
            'is_downloaded' => true,
        ]);
    }

    private function guessExtension(?string $mimeType, string $url): string
    {
        $fromMime = $mimeType ? explode('/', explode(';', $mimeType)[0])[1] ?? null : null;

        return $fromMime ?: (pathinfo(parse_url($url, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION) ?: 'bin');
    }
}

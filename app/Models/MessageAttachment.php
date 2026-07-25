<?php

namespace App\Models;

use App\Enums\AttachmentType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MessageAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'message_id',
        'type',
        'original_url',
        'path',
        'disk',
        'mime_type',
        'size',
        'is_downloaded',
    ];

    protected $casts = [
        'type' => AttachmentType::class,
        'is_downloaded' => 'boolean',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /**
     * Public URL to serve — prefers our own storage once downloaded,
     * falls back to Meta's (temporary) CDN url otherwise.
     */
    public function url(): string
    {
        if ($this->is_downloaded && $this->path) {
            return Storage::disk($this->disk)->url($this->path);
        }

        return $this->original_url;
    }
}

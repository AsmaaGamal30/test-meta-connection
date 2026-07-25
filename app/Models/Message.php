<?php

namespace App\Models;

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Enums\SocialPlatform;
use App\Enums\TemplateType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'conversation_id',
        'social_page_id',
        'platform',
        'mid',
        'sender_id',
        'sender_name',
        'receiver_id',
        'receiver_name',
        'type',
        'status',
        'body',
        'template_type',
        'payload',
        'error_message',
        'reaction',
        'is_read',
        'sent_at',
    ];

    protected $casts = [
        'platform' => SocialPlatform::class,
        'type' => MessageType::class,
        'status' => MessageStatus::class,
        'template_type' => TemplateType::class,
        'payload' => 'array',
        'is_read' => 'boolean',
        'sent_at' => 'datetime',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function socialPage(): BelongsTo
    {
        return $this->belongsTo(SocialPage::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MessageAttachment::class);
    }

    public function images(): HasMany
    {
        return $this->attachments()->where('type', 'image');
    }

    public function files(): HasMany
    {
        return $this->attachments()->where('type', 'file');
    }

    public function audios(): HasMany
    {
        return $this->attachments()->where('type', 'audio');
    }

    public function videos(): HasMany
    {
        return $this->attachments()->where('type', 'video');
    }

    public function hasFailed(): bool
    {
        return $this->status === MessageStatus::Failed;
    }

    /**
     * The template block of the stored Meta payload, which is what the thread
     * renders to mirror how Messenger and Instagram draw the message.
     *
     * Media attachments carry an `attachment.payload` of their own — a URL,
     * not a template — so the attachment type decides this, never the shape.
     *
     * @return array<string, mixed>|null
     */
    public function templatePayload(): ?array
    {
        if (($this->payload['attachment']['type'] ?? null) !== 'template') {
            return null;
        }

        return $this->payload['attachment']['payload'] ?? null;
    }

    /**
     * What the person tapped, when this message records a button press or a
     * quick reply rather than something they typed.
     *
     * @return array{title: string|null, payload: string|null}|null
     */
    public function tappedAction(): ?array
    {
        $action = $this->payload['postback'] ?? $this->payload['quick_reply'] ?? null;

        return $action === null ? null : [
            'title' => $action['title'] ?? null,
            'payload' => $action['payload'] ?? null,
        ];
    }

    /**
     * Quick reply chips travel alongside the message rather than inside it.
     *
     * @return array<int, array<string, mixed>>
     */
    public function quickReplies(): array
    {
        return $this->payload['quick_replies'] ?? [];
    }
}

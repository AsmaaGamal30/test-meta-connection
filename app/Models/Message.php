<?php

namespace App\Models;

use App\Enums\MessageType;
use App\Enums\SocialPlatform;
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
        'body',
        'reaction',
        'is_read',
        'sent_at',
    ];

    protected $casts = [
        'platform' => SocialPlatform::class,
        'type' => MessageType::class,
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
}

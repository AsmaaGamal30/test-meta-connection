<?php

namespace App\Models;

use App\Enums\SocialPlatform;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'social_page_id',
        'platform',
        'participant_id',
        'participant_name',
        'last_message_at',
        'unread_count',
    ];

    protected $casts = [
        'platform' => SocialPlatform::class,
        'last_message_at' => 'datetime',
    ];

    /**
     * Name to show for the participant. Falls back to a generic label when
     * Meta has not given us a profile name (e.g. the person blocked the
     * page or the lookup failed).
     */
    protected function displayName(): Attribute
    {
        return Attribute::get(fn (): string => $this->participant_name ?: __('Unknown participant'));
    }

    public function socialPage(): BelongsTo
    {
        return $this->belongsTo(SocialPage::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('sent_at');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany('sent_at');
    }
}

<?php

namespace App\Models;

use App\Enums\SocialPlatform;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SocialPage extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'platform',
        'page_id',
        'parent_page_id',
        'name',
        'access_token',
        'is_active',
    ];

    protected $casts = [
        'platform' => SocialPlatform::class,
        'access_token' => 'encrypted',
        'is_active' => 'boolean',
    ];

    protected $hidden = [
        'access_token',
    ];

    /**
     * The node Meta's Send API is addressed by for this page.
     *
     * An Instagram account connected through Facebook Login is messaged via
     * the Facebook Page that manages it — posting to the Instagram account
     * itself is refused with "(#3) Application does not have the capability
     * to make this API call", however complete the token's permissions are.
     * Webhooks still identify the account by its own ID, which is why the two
     * are stored separately.
     */
    public function messagingNodeId(): string
    {
        return $this->platform === SocialPlatform::Instagram
            ? ($this->parent_page_id ?: $this->page_id)
            : $this->page_id;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}

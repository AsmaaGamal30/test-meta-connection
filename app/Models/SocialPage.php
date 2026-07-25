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

<?php

namespace App\Models;

use App\Enums\SocialPlatform;
use App\Enums\TemplateType;
use App\Services\Templates\TemplateVariableResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'platform',
        'definition',
        'is_active',
    ];

    protected $casts = [
        'type' => TemplateType::class,
        'platform' => SocialPlatform::class,
        'definition' => 'array',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Templates usable on a platform: either built for it, or platform-agnostic
     * and of a type that platform accepts.
     */
    public function scopeUsableOn(Builder $query, SocialPlatform $platform): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('platform')->orWhere('platform', $platform))
            ->whereIn('type', array_map(
                static fn (TemplateType $type): string => $type->value,
                TemplateType::supportedOn($platform),
            ));
    }

    /**
     * Every `{{ placeholder }}` in the definition, in the order it appears.
     *
     * @return array<int, string>
     */
    public function variables(): array
    {
        return TemplateVariableResolver::extract($this->definition ?? []);
    }

    /**
     * The definition with each placeholder replaced by the given value.
     *
     * @param  array<string, string>  $values
     * @return array<string, mixed>
     */
    public function render(array $values): array
    {
        return TemplateVariableResolver::substitute($this->definition ?? [], $values);
    }
}

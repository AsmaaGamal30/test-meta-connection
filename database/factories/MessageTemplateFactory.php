<?php

namespace Database\Factories;

use App\Enums\SocialPlatform;
use App\Enums\TemplateType;
use App\Models\MessageTemplate;
use App\Models\User;
use App\Services\Templates\TemplateStarters;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessageTemplate>
 */
class MessageTemplateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => ucfirst(fake()->unique()->words(2, asText: true)),
            'type' => TemplateType::Button,
            'platform' => null,
            'definition' => TemplateStarters::all()[TemplateType::Button->value],
            'is_active' => true,
        ];
    }

    public function ofType(TemplateType $type): static
    {
        return $this->state(fn (): array => [
            'type' => $type,
            'definition' => TemplateStarters::all()[$type->value],
        ]);
    }

    public function forPlatform(SocialPlatform $platform): static
    {
        return $this->state(fn (): array => ['platform' => $platform]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}

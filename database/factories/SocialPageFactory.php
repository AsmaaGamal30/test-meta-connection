<?php

namespace Database\Factories;

use App\Enums\SocialPlatform;
use App\Models\SocialPage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocialPage>
 */
class SocialPageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'platform' => SocialPlatform::Facebook,
            'page_id' => (string) fake()->unique()->numerify('###############'),
            'name' => fake()->company(),
            'access_token' => fake()->sha256(),
            'is_active' => true,
        ];
    }

    public function instagram(): static
    {
        return $this->state(fn (array $attributes) => [
            'platform' => SocialPlatform::Instagram,
        ]);
    }

    public function disconnected(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}

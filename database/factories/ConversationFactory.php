<?php

namespace Database\Factories;

use App\Enums\SocialPlatform;
use App\Models\Conversation;
use App\Models\SocialPage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'social_page_id' => SocialPage::factory(),
            'platform' => SocialPlatform::Facebook,
            'participant_id' => (string) fake()->unique()->numerify('###############'),
            'participant_name' => fake()->name(),
            'last_message_at' => fake()->dateTimeBetween('-1 month'),
            'unread_count' => 0,
        ];
    }
}

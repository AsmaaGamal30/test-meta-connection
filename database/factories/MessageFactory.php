<?php

namespace Database\Factories;

use App\Enums\MessageType;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'conversation_id' => Conversation::factory(),
            'mid' => 'm_'.fake()->unique()->sha1(),
            'sender_name' => fake()->name(),
            'receiver_name' => fake()->company(),
            'type' => MessageType::Text,
            'body' => fake()->sentence(),
            'is_read' => false,
            'sent_at' => fake()->dateTimeBetween('-1 month'),
        ];
    }

    /**
     * Messages default to an inbound message from the participant to the page.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Message $message) {
            $conversation = $this->resolveConversation($message);

            $message->forceFill([
                'social_page_id' => $message->social_page_id ?? $conversation->social_page_id,
                'platform' => $message->platform ?? $conversation->platform,
                'sender_id' => $message->sender_id ?? $conversation->participant_id,
                'receiver_id' => $message->receiver_id ?? $conversation->socialPage->page_id,
            ]);
        });
    }

    /**
     * A message the page sent to the participant.
     */
    public function outgoing(): static
    {
        return $this->afterMaking(function (Message $message) {
            $conversation = $this->resolveConversation($message);

            $message->forceFill([
                'sender_id' => $conversation->socialPage->page_id,
                'receiver_id' => $conversation->participant_id,
                'is_read' => true,
            ]);
        });
    }

    private function resolveConversation(Message $message): Conversation
    {
        return Conversation::with('socialPage')->findOrFail($message->conversation_id);
    }
}

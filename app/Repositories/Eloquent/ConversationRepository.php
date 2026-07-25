<?php

namespace App\Repositories\Eloquent;

use App\Models\Conversation;
use App\Models\SocialPage;
use App\Repositories\Contracts\ConversationRepositoryInterface;

class ConversationRepository implements ConversationRepositoryInterface
{
    public function firstOrCreateForParticipant(
        SocialPage $page,
        string $participantId,
        ?string $participantName = null
    ): Conversation {
        $conversation = Conversation::query()->firstOrCreate(
            [
                'social_page_id' => $page->id,
                'participant_id' => $participantId,
            ],
            [
                'platform' => $page->platform,
                'participant_name' => $participantName,
            ]
        );

        if ($participantName && $conversation->participant_name !== $participantName) {
            $conversation->update(['participant_name' => $participantName]);
        }

        $conversation->setRelation('socialPage', $page);

        return $conversation;
    }

    public function touchLastMessageAt(Conversation $conversation, \DateTimeInterface $at): void
    {
        $conversation->update(['last_message_at' => $at]);
    }

    public function incrementUnread(Conversation $conversation): void
    {
        $conversation->increment('unread_count');
    }

    public function markRead(Conversation $conversation): void
    {
        $conversation->update(['unread_count' => 0]);
        $conversation->messages()->where('is_read', false)->update(['is_read' => true]);
    }
}

<?php

namespace App\Repositories\Contracts;

use App\Models\Conversation;
use App\Models\SocialPage;

interface ConversationRepositoryInterface
{
    /**
     * Find an existing conversation with this participant on this page,
     * or create a new one.
     */
    public function firstOrCreateForParticipant(
        SocialPage $page,
        string $participantId,
        ?string $participantName = null
    ): Conversation;

    public function touchLastMessageAt(Conversation $conversation, \DateTimeInterface $at): void;

    public function incrementUnread(Conversation $conversation): void;

    public function markRead(Conversation $conversation): void;
}

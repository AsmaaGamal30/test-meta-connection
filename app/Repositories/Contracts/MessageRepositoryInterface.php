<?php

namespace App\Repositories\Contracts;

use App\DataTransferObjects\IncomingMessageData;
use App\Models\Conversation;
use App\Models\Message;

interface MessageRepositoryInterface
{
    public function existsByMid(string $mid): bool;

    public function createFromIncoming(Conversation $conversation, IncomingMessageData $data): Message;

    public function findByMid(string $mid): ?Message;

    public function applyReaction(string $mid, ?string $reaction): ?Message;
}

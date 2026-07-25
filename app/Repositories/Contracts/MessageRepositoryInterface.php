<?php

namespace App\Repositories\Contracts;

use App\DataTransferObjects\IncomingMessageData;
use App\DataTransferObjects\OutgoingMessageData;
use App\Models\Conversation;
use App\Models\Message;
use AsmaaGamal\MetaMessaging\Responses\MessageResponse;

interface MessageRepositoryInterface
{
    public function existsByMid(string $mid): bool;

    public function createFromIncoming(Conversation $conversation, IncomingMessageData $data): Message;

    /**
     * Record a message the page sent, whether Meta accepted it or not.
     *
     * @param  array<string, mixed>  $payload  the message block sent to Meta
     */
    public function createOutgoing(
        Conversation $conversation,
        OutgoingMessageData $data,
        array $payload,
        MessageResponse $response,
    ): Message;

    public function findByMid(string $mid): ?Message;

    public function applyReaction(string $mid, ?string $reaction): ?Message;
}

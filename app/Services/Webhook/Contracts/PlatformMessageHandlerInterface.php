<?php

namespace App\Services\Webhook\Contracts;

use App\DataTransferObjects\IncomingMessageData;
use App\DataTransferObjects\ReactionData;

interface PlatformMessageHandlerInterface
{
    /**
     * Parse a single "messaging" entry from Meta's webhook payload into
     * a normalized IncomingMessageData, or null if it isn't a message
     * we care about (e.g. delivery receipts, echoes of our own sends).
     */
    public function parseMessage(string $pageId, array $messagingEvent): ?IncomingMessageData;

    /**
     * Parse a single "messaging" entry that represents a template button
     * the person tapped, or null if this event isn't a postback.
     */
    public function parsePostback(string $pageId, array $messagingEvent): ?IncomingMessageData;

    /**
     * Parse a single "messaging" entry that represents a reaction
     * add/remove event, or null if this event isn't a reaction.
     */
    public function parseReaction(string $pageId, array $messagingEvent): ?ReactionData;
}

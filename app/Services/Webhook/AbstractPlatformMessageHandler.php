<?php

namespace App\Services\Webhook;

use App\DataTransferObjects\AttachmentData;
use App\DataTransferObjects\IncomingMessageData;
use App\DataTransferObjects\ReactionData;
use App\Enums\SocialPlatform;
use App\Services\Webhook\Contracts\PlatformMessageHandlerInterface;
use Carbon\Carbon;

abstract class AbstractPlatformMessageHandler implements PlatformMessageHandlerInterface
{
    abstract protected function platform(): SocialPlatform;

    public function parseMessage(string $pageId, array $event): ?IncomingMessageData
    {
        $message = $event['message'] ?? null;

        if (! $message) {
            return null;
        }

        // Ignore deletions / other non-content message updates.
        if (empty($message['text']) && empty($message['attachments'])) {
            return null;
        }

        $attachments = array_map(
            fn (array $a) => AttachmentData::fromMetaPayload($a),
            $message['attachments'] ?? []
        );

        return new IncomingMessageData(
            platform: $this->platform(),
            pageId: $pageId,
            mid: $message['mid'],
            senderId: (string) $event['sender']['id'],
            receiverId: (string) $event['recipient']['id'],
            body: $message['text'] ?? null,
            attachments: $attachments,
            sentAt: isset($event['timestamp'])
                ? Carbon::createFromTimestampMs($event['timestamp'])
                : now(),
            // Meta re-delivers the page's own outgoing messages as echoes,
            // which is how messages sent from the Page inbox reach us.
            isEcho: (bool) ($message['is_echo'] ?? false),
        );
    }

    public function parseReaction(string $pageId, array $event): ?ReactionData
    {
        $reaction = $event['reaction'] ?? null;

        if (! $reaction) {
            return null;
        }

        return new ReactionData(
            platform: $this->platform(),
            pageId: $pageId,
            mid: $reaction['mid'],
            reaction: $reaction['action'] === 'react' ? ($reaction['reaction'] ?? $reaction['emoji'] ?? null) : null,
        );
    }
}

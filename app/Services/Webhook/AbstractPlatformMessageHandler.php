<?php

namespace App\Services\Webhook;

use App\DataTransferObjects\AttachmentData;
use App\DataTransferObjects\IncomingMessageData;
use App\DataTransferObjects\ReactionData;
use App\Enums\MessageType;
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
            sentAt: $this->sentAt($event),
            // Meta re-delivers the page's own outgoing messages as echoes,
            // which is how messages sent from the Page inbox reach us.
            isEcho: (bool) ($message['is_echo'] ?? false),
            // A quick reply arrives as ordinary text; the payload it carries is
            // the only way to tell which chip was tapped.
            payload: isset($message['quick_reply'])
                ? ['quick_reply' => ['title' => $message['text'] ?? null, 'payload' => $message['quick_reply']['payload'] ?? null]]
                : null,
        );
    }

    /**
     * A template button the person tapped. Meta delivers these as their own
     * event rather than as a message, so without this they are lost.
     */
    public function parsePostback(string $pageId, array $event): ?IncomingMessageData
    {
        $postback = $event['postback'] ?? null;

        if (! $postback) {
            return null;
        }

        return new IncomingMessageData(
            platform: $this->platform(),
            pageId: $pageId,
            // Meta omits the mid on some postbacks; the sender and timestamp
            // still identify the tap uniquely enough to deduplicate it.
            mid: $postback['mid'] ?? 'pb_'.$event['sender']['id'].'_'.($event['timestamp'] ?? now()->timestamp),
            senderId: (string) $event['sender']['id'],
            receiverId: (string) $event['recipient']['id'],
            body: $postback['title'] ?? null,
            attachments: [],
            sentAt: $this->sentAt($event),
            payload: ['postback' => [
                'title' => $postback['title'] ?? null,
                'payload' => $postback['payload'] ?? null,
            ]],
            forcedType: MessageType::Postback,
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
            // Prefer the emoji Meta sends so the thread shows what the person
            // actually picked, rather than its internal name ("love").
            reaction: ($reaction['action'] ?? 'react') === 'react'
                ? ($reaction['emoji'] ?? $reaction['reaction'] ?? null)
                : null,
        );
    }

    private function sentAt(array $event): Carbon
    {
        return isset($event['timestamp'])
            ? Carbon::createFromTimestampMs($event['timestamp'])
            : now();
    }
}

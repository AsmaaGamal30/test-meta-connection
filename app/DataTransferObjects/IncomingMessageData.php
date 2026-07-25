<?php

namespace App\DataTransferObjects;

use App\Enums\MessageType;
use App\Enums\SocialPlatform;
use Carbon\Carbon;

final class IncomingMessageData
{
    /**
     * @param  AttachmentData[]  $attachments
     * @param  array<string, mixed>|null  $payload  the raw Meta detail worth keeping,
     *                                              such as the button that was tapped
     */
    public function __construct(
        public readonly SocialPlatform $platform,
        public readonly string $pageId,
        public readonly string $mid,
        public readonly string $senderId,
        public readonly string $receiverId,
        public readonly ?string $body,
        public readonly array $attachments,
        public readonly Carbon $sentAt,
        public readonly ?string $reaction = null,
        public readonly bool $isEcho = false,
        public readonly ?array $payload = null,
        public readonly ?MessageType $forcedType = null,
    ) {}

    /**
     * The person on the other side of the conversation. On an echo (a
     * message the page itself sent) that is the recipient, not the sender.
     */
    public function participantId(): string
    {
        return $this->isEcho ? $this->receiverId : $this->senderId;
    }

    public function type(): MessageType
    {
        if ($this->forcedType !== null) {
            return $this->forcedType;
        }

        $hasBody = filled($this->body);
        $hasAttachments = count($this->attachments) > 0;

        return match (true) {
            $hasBody && $hasAttachments => MessageType::Mixed,
            $hasAttachments => $this->attachments[0]->type->value === 'image' ? MessageType::Image
                : ($this->attachments[0]->type->value === 'video' ? MessageType::Video
                : ($this->attachments[0]->type->value === 'audio' ? MessageType::Audio
                : MessageType::File)),
            $hasBody => MessageType::Text,
            default => MessageType::Unsupported,
        };
    }
}

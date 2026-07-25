<?php

namespace App\DataTransferObjects;

use App\Enums\AttachmentType;
use App\Enums\MessageType;
use App\Enums\TemplateType;
use AsmaaGamal\MetaMessaging\Contracts\Template;
use AsmaaGamal\MetaMessaging\Messages\QuickReply;

/**
 * One message the page is about to send.
 *
 * Mirrors IncomingMessageData on the other side of the pipeline: it carries
 * everything the send needs and everything the stored record wants, so the
 * service layer never has to reach back into the request.
 */
final class OutgoingMessageData
{
    /**
     * @param  array<int, QuickReply>  $quickReplies
     */
    private function __construct(
        public readonly MessageType $type,
        public readonly ?string $body = null,
        public readonly ?AttachmentType $attachmentType = null,
        public readonly ?string $attachmentUrl = null,
        public readonly ?string $attachmentPath = null,
        public readonly ?string $attachmentDisk = null,
        public readonly ?string $attachmentMimeType = null,
        public readonly ?int $attachmentSize = null,
        public readonly ?TemplateType $templateType = null,
        public readonly ?Template $template = null,
        public readonly array $quickReplies = [],
        public readonly ?string $replyToMid = null,
    ) {}

    public static function text(string $body, ?string $replyToMid = null): self
    {
        return new self(type: MessageType::Text, body: $body, replyToMid: $replyToMid);
    }

    /**
     * A file already stored on one of our own disks, sent to Meta by its
     * public URL so Meta fetches it rather than us streaming it twice.
     */
    public static function attachment(
        AttachmentType $type,
        string $url,
        string $path,
        string $disk,
        ?string $mimeType = null,
        ?int $size = null,
        ?string $replyToMid = null,
    ): self {
        return new self(
            type: match ($type) {
                AttachmentType::Image => MessageType::Image,
                AttachmentType::Video => MessageType::Video,
                AttachmentType::Audio => MessageType::Audio,
                AttachmentType::File => MessageType::File,
            },
            attachmentType: $type,
            attachmentUrl: $url,
            attachmentPath: $path,
            attachmentDisk: $disk,
            attachmentMimeType: $mimeType,
            attachmentSize: $size,
            replyToMid: $replyToMid,
        );
    }

    /**
     * @param  array<int, QuickReply>  $quickReplies
     */
    public static function template(
        TemplateType $templateType,
        Template $template,
        array $quickReplies = [],
        ?string $replyToMid = null,
    ): self {
        return new self(
            type: MessageType::Template,
            templateType: $templateType,
            template: $template,
            quickReplies: $quickReplies,
            replyToMid: $replyToMid,
        );
    }

    public function hasAttachment(): bool
    {
        return $this->attachmentType !== null;
    }
}

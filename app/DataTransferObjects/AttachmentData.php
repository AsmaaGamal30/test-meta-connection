<?php

namespace App\DataTransferObjects;

use App\Enums\AttachmentType;

final class AttachmentData
{
    public function __construct(
        public readonly AttachmentType $type,
        public readonly string $url,
    ) {
    }

    public static function fromMetaPayload(array $attachment): self
    {
        return new self(
            type: AttachmentType::fromMeta($attachment['type'] ?? 'file'),
            url: $attachment['payload']['url'] ?? '',
        );
    }
}

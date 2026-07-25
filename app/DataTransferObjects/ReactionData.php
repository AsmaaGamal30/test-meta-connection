<?php

namespace App\DataTransferObjects;

use App\Enums\SocialPlatform;

final class ReactionData
{
    public function __construct(
        public readonly SocialPlatform $platform,
        public readonly string $pageId,
        public readonly string $mid,
        public readonly ?string $reaction,
    ) {
    }
}

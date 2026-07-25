<?php

namespace App\Enums;

enum SocialPlatform: string
{
    case Facebook = 'facebook';
    case Instagram = 'instagram';

    /**
     * Resolve the platform from Meta's webhook "object" field.
     */
    public static function fromWebhookObject(string $object): self
    {
        return match ($object) {
            'page' => self::Facebook,
            'instagram' => self::Instagram,
            default => throw new \InvalidArgumentException("Unsupported webhook object [{$object}]"),
        };
    }
}

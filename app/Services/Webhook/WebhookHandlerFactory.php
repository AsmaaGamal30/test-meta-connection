<?php

namespace App\Services\Webhook;

use App\Enums\SocialPlatform;
use App\Services\Webhook\Contracts\PlatformMessageHandlerInterface;

class WebhookHandlerFactory
{
    public function make(SocialPlatform $platform): PlatformMessageHandlerInterface
    {
        return match ($platform) {
            SocialPlatform::Facebook => app(FacebookMessageHandler::class),
            SocialPlatform::Instagram => app(InstagramMessageHandler::class),
        };
    }
}

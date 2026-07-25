<?php

namespace App\Services\Webhook;

use App\Enums\SocialPlatform;

class InstagramMessageHandler extends AbstractPlatformMessageHandler
{
    protected function platform(): SocialPlatform
    {
        return SocialPlatform::Instagram;
    }

    // Instagram DMs currently follow the same "messaging" shape as
    // Messenger, so no overrides are needed today. This class exists so
    // IG-specific quirks (e.g. story replies, ephemeral media) can be
    // handled here later without touching the Facebook handler.
}

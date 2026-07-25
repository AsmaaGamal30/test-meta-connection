<?php

namespace App\Services;

use App\Enums\SocialPlatform;
use App\Models\SocialPage;
use AsmaaGamal\MetaMessaging\Channels\MessagingChannel;
use AsmaaGamal\MetaMessaging\Facades\Meta;

/**
 * Hands back a package channel bound to one connected page.
 *
 * Credentials live on the SocialPage rather than in config — the app manages
 * many pages for many users — so every channel is built with that page's own
 * token and ID.
 */
class MetaChannelResolver
{
    public function for(SocialPage $page): MessagingChannel
    {
        $channel = match ($page->platform) {
            SocialPlatform::Facebook => Meta::facebook(),
            SocialPlatform::Instagram => Meta::instagram(),
        };

        return $channel->usingToken($page->access_token, $page->messagingNodeId());
    }
}

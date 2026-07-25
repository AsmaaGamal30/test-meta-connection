<?php

namespace App\Services\Webhook;

use App\Enums\SocialPlatform;

class FacebookMessageHandler extends AbstractPlatformMessageHandler
{
    protected function platform(): SocialPlatform
    {
        return SocialPlatform::Facebook;
    }
}

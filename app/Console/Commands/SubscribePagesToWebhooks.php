<?php

namespace App\Console\Commands;

use App\Enums\SocialPlatform;
use App\Models\SocialPage;
use App\Services\MetaOAuthService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('meta:subscribe-pages')]
#[Description('Re-subscribe connected pages to the webhook fields in config/meta.php')]
class SubscribePagesToWebhooks extends Command
{
    /**
     * Meta stores the subscribed fields per page at subscription time, so
     * changing config/meta.php only affects pages connected afterwards.
     * This re-applies the current field list to pages already connected.
     */
    public function handle(MetaOAuthService $oauth): int
    {
        // Instagram accounts are covered by the Page they are linked to,
        // so only Facebook pages carry a webhook subscription.
        $pages = SocialPage::query()
            ->where('platform', SocialPlatform::Facebook)
            ->where('is_active', true)
            ->get();

        if ($pages->isEmpty()) {
            $this->components->warn('No active Facebook pages are connected.');

            return self::SUCCESS;
        }

        $this->components->info('Subscribing to: '.implode(', ', config('meta.page_subscribed_fields')));

        $failed = 0;

        foreach ($pages as $page) {
            $subscribed = $oauth->subscribePageToWebhooks($page->page_id, $page->access_token);

            $this->components->twoColumnDetail(
                $page->name ?? $page->page_id,
                $subscribed ? '<fg=green>subscribed</>' : '<fg=red>failed</>'
            );

            $failed += $subscribed ? 0 : 1;
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}

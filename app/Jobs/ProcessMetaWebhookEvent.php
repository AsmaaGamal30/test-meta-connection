<?php

namespace App\Jobs;

use App\Enums\SocialPlatform;
use App\Services\MessageIngestionService;
use App\Services\Webhook\WebhookHandlerFactory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessMetaWebhookEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 15;

    public function __construct(
        public readonly string $platform,
        public readonly string $pageId,
        public readonly array $messagingEvent,
    ) {
    }

    public function handle(WebhookHandlerFactory $factory, MessageIngestionService $ingestion): void
    {
        $platform = SocialPlatform::from($this->platform);
        $handler = $factory->make($platform);

        if ($message = $handler->parseMessage($this->pageId, $this->messagingEvent)) {
            $ingestion->ingestMessage($message);

            return;
        }

        if ($reaction = $handler->parseReaction($this->pageId, $this->messagingEvent)) {
            $ingestion->ingestReaction($reaction);
        }

    }
}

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
use Illuminate\Support\Facades\Log;

class ProcessMetaWebhookEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 15;

    public function __construct(
        public readonly string $platform,
        public readonly string $pageId,
        public readonly array $messagingEvent,
    ) {}

    public function handle(WebhookHandlerFactory $factory, MessageIngestionService $ingestion): void
    {
        $platform = SocialPlatform::from($this->platform);
        $handler = $factory->make($platform);

        if ($message = $handler->parseMessage($this->pageId, $this->messagingEvent)) {
            $ingestion->ingestMessage($message);

            return;
        }

        // A template button or quick reply the person tapped. Meta delivers it
        // as its own event, so it never looks like a message.
        if ($postback = $handler->parsePostback($this->pageId, $this->messagingEvent)) {
            $ingestion->ingestMessage($postback);

            return;
        }

        if ($reaction = $handler->parseReaction($this->pageId, $this->messagingEvent)) {
            $ingestion->ingestReaction($reaction);

            return;
        }

        Log::info('Ignoring unhandled Meta webhook event', [
            'platform' => $this->platform,
            'page_id' => $this->pageId,
            'keys' => array_keys($this->messagingEvent),
        ]);
    }
}

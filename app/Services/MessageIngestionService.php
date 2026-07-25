<?php

namespace App\Services;

use App\DataTransferObjects\IncomingMessageData;
use App\DataTransferObjects\ReactionData;
use App\Enums\SocialPlatform;
use App\Events\MessageReactionUpdated;
use App\Events\MessageReceived;
use App\Models\SocialPage;
use App\Repositories\Contracts\ConversationRepositoryInterface;
use App\Repositories\Contracts\MessageRepositoryInterface;
use Illuminate\Support\Facades\Log;

class MessageIngestionService
{
    public function __construct(
        private readonly ConversationRepositoryInterface $conversations,
        private readonly MessageRepositoryInterface $messages,
        private readonly MetaProfileService $profiles,
    ) {}

    public function ingestMessage(IncomingMessageData $data): void
    {
        if ($this->messages->existsByMid($data->mid)) {
            Log::info('Skipping duplicate inbound message', ['mid' => $data->mid]);

            return;
        }

        $page = $this->resolvePage($data->platform, $data->pageId);

        if (! $page) {
            Log::warning('Received message for unknown/inactive page', [
                'platform' => $data->platform->value,
                'page_id' => $data->pageId,
            ]);

            return;
        }

        $participantId = $data->participantId();

        $conversation = $this->conversations->firstOrCreateForParticipant(
            page: $page,
            participantId: $participantId,
            participantName: $this->profiles->resolveParticipantName($page, $participantId),
        );

        $message = $this->messages->createFromIncoming($conversation, $data);

        $this->conversations->touchLastMessageAt($conversation, $data->sentAt);

        // Messages the page sent itself are already "read" by definition.
        if (! $data->isEcho) {
            $this->conversations->incrementUnread($conversation);
        }

        MessageReceived::dispatch($message);
    }

    public function ingestReaction(ReactionData $data): void
    {
        $message = $this->messages->applyReaction($data->mid, $data->reaction);

        if (! $message) {
            // The reaction targets a message we never stored — usually one
            // sent before the page was connected.
            Log::warning('Received a reaction for an unknown message', [
                'mid' => $data->mid,
                'reaction' => $data->reaction,
            ]);

            return;
        }

        MessageReactionUpdated::dispatch($message);
    }

    private function resolvePage(SocialPlatform $platform, string $pageId): ?SocialPage
    {
        return SocialPage::query()
            ->where('platform', $platform)
            ->where('page_id', $pageId)
            ->where('is_active', true)
            ->first();
    }
}

<?php

namespace App\Services;

use App\DataTransferObjects\OutgoingMessageData;
use App\Enums\AttachmentType;
use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Repositories\Contracts\ConversationRepositoryInterface;
use App\Repositories\Contracts\MessageRepositoryInterface;
use AsmaaGamal\MetaMessaging\Enums\AttachmentType as MetaAttachmentType;
use AsmaaGamal\MetaMessaging\Messages\MessageBuilder;
use Illuminate\Support\Facades\Log;

/**
 * Sends a message out through Meta and records it in the thread.
 *
 * The mirror image of MessageIngestionService: one entry point, one stored
 * Message either way. A rejected send is stored too, so the thread shows what
 * was attempted and why Meta refused it instead of silently losing it.
 */
class MessageSendingService
{
    public function __construct(
        private readonly MetaChannelResolver $channels,
        private readonly ConversationRepositoryInterface $conversations,
        private readonly MessageRepositoryInterface $messages,
    ) {}

    public function send(Conversation $conversation, OutgoingMessageData $data): Message
    {
        $builder = $this->compose($conversation, $data);

        // sendSafely() folds pre-flight validation failures into the response,
        // so one branch covers a bad payload and a Meta rejection alike.
        $response = $builder->sendSafely();

        if ($response->failed()) {
            Log::warning('Failed to send Meta message', [
                'conversation_id' => $conversation->id,
                'platform' => $conversation->platform->value,
                'error' => $response->error()?->toArray(),
            ]);
        }

        $message = $this->messages->createOutgoing(
            conversation: $conversation,
            data: $data,
            payload: $builder->toPayload()['message'] ?? [],
            response: $response,
        );

        if (! $response->failed()) {
            $this->conversations->touchLastMessageAt($conversation, $message->sent_at);

            MessageSent::dispatch($message);
        }

        return $message;
    }

    /**
     * Translate our outgoing DTO into the package's fluent builder.
     */
    private function compose(Conversation $conversation, OutgoingMessageData $data): MessageBuilder
    {
        $builder = $this->channels->for($conversation->socialPage)->to($conversation->participant_id);

        match (true) {
            $data->template !== null => $builder->template($data->template),
            $data->hasAttachment() => $builder->attachment(
                $this->metaAttachmentType($data->attachmentType),
                (string) $data->attachmentUrl,
            ),
            default => $builder->text((string) $data->body),
        };

        if ($data->quickReplies !== []) {
            $builder->quickReplies($data->quickReplies);
        }

        if ($data->replyToMid !== null) {
            $builder->replyTo($data->replyToMid);
        }

        return $builder;
    }

    private function metaAttachmentType(AttachmentType $type): MetaAttachmentType
    {
        return match ($type) {
            AttachmentType::Image => MetaAttachmentType::Image,
            AttachmentType::Video => MetaAttachmentType::Video,
            AttachmentType::Audio => MetaAttachmentType::Audio,
            AttachmentType::File => MetaAttachmentType::File,
        };
    }
}

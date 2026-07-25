<?php

namespace App\Repositories\Eloquent;

use App\DataTransferObjects\IncomingMessageData;
use App\DataTransferObjects\OutgoingMessageData;
use App\Enums\MessageStatus;
use App\Jobs\DownloadMessageAttachment;
use App\Models\Conversation;
use App\Models\Message;
use App\Repositories\Contracts\MessageRepositoryInterface;
use AsmaaGamal\MetaMessaging\Responses\MessageResponse;
use Illuminate\Support\Facades\DB;

class MessageRepository implements MessageRepositoryInterface
{
    public function existsByMid(string $mid): bool
    {
        return Message::query()->where('mid', $mid)->exists();
    }

    public function findByMid(string $mid): ?Message
    {
        return Message::query()->where('mid', $mid)->first();
    }

    public function createFromIncoming(Conversation $conversation, IncomingMessageData $data): Message
    {
        return DB::transaction(function () use ($conversation, $data) {
            $message = Message::query()->create([
                'conversation_id' => $conversation->id,
                'social_page_id' => $conversation->social_page_id,
                'platform' => $data->platform,
                'mid' => $data->mid,
                'sender_id' => $data->senderId,
                'sender_name' => $this->resolveNameFor($conversation, $data->senderId),
                'receiver_id' => $data->receiverId,
                'receiver_name' => $this->resolveNameFor($conversation, $data->receiverId),
                'type' => $data->type(),
                'body' => $data->body,
                'payload' => $data->payload,
                'reaction' => $data->reaction,
                'is_read' => $data->isEcho,
                'sent_at' => $data->sentAt,
            ]);

            foreach ($data->attachments as $attachment) {
                $stored = $message->attachments()->create([
                    'type' => $attachment->type,
                    'original_url' => $attachment->url,
                ]);

                // Meta's CDN links expire — pull the file into our own
                // storage in the background rather than blocking the webhook.
                DownloadMessageAttachment::dispatch($stored->id);
            }

            return $message->load('attachments');
        });
    }

    public function createOutgoing(
        Conversation $conversation,
        OutgoingMessageData $data,
        array $payload,
        MessageResponse $response,
    ): Message {
        return DB::transaction(function () use ($conversation, $data, $payload, $response) {
            $page = $conversation->socialPage;

            $message = Message::query()->create([
                'conversation_id' => $conversation->id,
                'social_page_id' => $conversation->social_page_id,
                'platform' => $conversation->platform,
                // A rejected send never gets a mid; the echo webhook for an
                // accepted one carries this same mid and is deduplicated by it.
                'mid' => $response->messageId(),
                'sender_id' => $page->page_id,
                'sender_name' => $page->name,
                'receiver_id' => $conversation->participant_id,
                'receiver_name' => $conversation->participant_name,
                'type' => $data->type,
                'status' => $response->failed() ? MessageStatus::Failed : MessageStatus::Sent,
                'body' => $data->body,
                'template_type' => $data->templateType,
                'payload' => $payload,
                'error_message' => $response->error()?->summary(),
                'is_read' => true,
                'sent_at' => now(),
            ]);

            if ($data->hasAttachment()) {
                $message->attachments()->create([
                    'type' => $data->attachmentType,
                    'original_url' => $data->attachmentUrl,
                    // We uploaded the file ourselves, so there is nothing to
                    // pull back down from Meta's CDN later.
                    'path' => $data->attachmentPath,
                    'disk' => $data->attachmentDisk,
                    'mime_type' => $data->attachmentMimeType,
                    'size' => $data->attachmentSize,
                    'is_downloaded' => true,
                ]);
            }

            return $message->load('attachments');
        });
    }

    /**
     * A message always runs between the conversation participant and the
     * page itself, so either side's name is known without another API call.
     */
    private function resolveNameFor(Conversation $conversation, string $participantOrPageId): ?string
    {
        return $conversation->participant_id === $participantOrPageId
            ? $conversation->participant_name
            : $conversation->socialPage->name;
    }

    public function applyReaction(string $mid, ?string $reaction): ?Message
    {
        $message = $this->findByMid($mid);

        $message?->update(['reaction' => $reaction]);

        return $message;
    }
}

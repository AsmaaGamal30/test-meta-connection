<?php

namespace App\Repositories\Eloquent;

use App\DataTransferObjects\IncomingMessageData;
use App\Jobs\DownloadMessageAttachment;
use App\Models\Conversation;
use App\Models\Message;
use App\Repositories\Contracts\MessageRepositoryInterface;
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

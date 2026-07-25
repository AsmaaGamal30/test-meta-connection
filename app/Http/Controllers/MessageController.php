<?php

namespace App\Http\Controllers;

use App\DataTransferObjects\OutgoingMessageData;
use App\Http\Controllers\Concerns\AuthorizesConversations;
use App\Http\Requests\SendMessageRequest;
use App\Models\Conversation;
use App\Services\MessageSendingService;
use App\Services\OutgoingAttachmentService;
use Illuminate\Http\RedirectResponse;

class MessageController extends Controller
{
    use AuthorizesConversations;

    public function __construct(
        private readonly MessageSendingService $sender,
        private readonly OutgoingAttachmentService $attachments,
    ) {}

    /**
     * Send a text message or a single media attachment into a conversation.
     */
    public function store(SendMessageRequest $request, Conversation $conversation): RedirectResponse
    {
        $this->authorizeConversation($request, $conversation);

        $replyToMid = $request->input('reply_to_mid');

        $data = $request->hasFile('attachment')
            ? $this->attachments->store($request->file('attachment'), $replyToMid)
            : OutgoingMessageData::text($request->string('body')->toString(), $replyToMid);

        $message = $this->sender->send($conversation, $data);

        return $message->hasFailed()
            ? back()->with('error', $message->error_message)
            : back()->with('status', __('Message sent.'));
    }
}

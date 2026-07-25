<?php

namespace App\Http\Controllers;

use App\DataTransferObjects\OutgoingMessageData;
use App\Http\Controllers\Concerns\AuthorizesConversations;
use App\Http\Requests\SendTemplateRequest;
use App\Models\Conversation;
use App\Services\MessageSendingService;
use App\Services\Templates\TemplateFactory;
use App\Services\Templates\TemplateVariableResolver;
use Illuminate\Http\RedirectResponse;

class ConversationTemplateController extends Controller
{
    use AuthorizesConversations;

    public function __construct(
        private readonly MessageSendingService $sender,
        private readonly TemplateFactory $templates,
    ) {}

    /**
     * Send a saved template into a conversation, with its variables filled in.
     */
    public function store(SendTemplateRequest $request, Conversation $conversation): RedirectResponse
    {
        $this->authorizeConversation($request, $conversation);

        $template = $request->template();

        abort_unless($template->type->isSupportedOn($conversation->platform), 422);

        $definition = TemplateVariableResolver::compose(
            $template->definition,
            $request->fieldOverrides(),
            $request->variableValues(),
        );

        $message = $this->sender->send($conversation, OutgoingMessageData::template(
            templateType: $template->type,
            template: $this->templates->make($template->type, $definition),
            quickReplies: $this->templates->quickReplies($definition),
            replyToMid: $request->input('reply_to_mid'),
        ));

        return $message->hasFailed()
            ? back()->with('error', $message->error_message)
            : back()->with('status', __('Template ":name" sent.', ['name' => $template->name]));
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesConversations;
use App\Models\Conversation;
use App\Repositories\Contracts\MessageTemplateRepositoryInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    use AuthorizesConversations;

    public function __construct(private readonly MessageTemplateRepositoryInterface $templates) {}

    /**
     * List every conversation belonging to the authenticated user's pages.
     */
    public function index(Request $request): View
    {
        $request->validate([
            'social_page' => 'nullable|integer',
            'search' => 'nullable|string|max:255',
        ]);

        $pages = $request->user()->socialPages()->orderBy('name')->get();

        $conversations = Conversation::query()
            ->whereIn('social_page_id', $pages->modelKeys())
            ->when($request->integer('social_page'), fn ($query, $pageId) => $query->where('social_page_id', $pageId))
            ->when($request->string('search')->toString(), function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('participant_name', 'like', "%{$search}%")
                        ->orWhere('participant_id', 'like', "%{$search}%");
                });
            })
            ->with(['socialPage', 'latestMessage'])
            ->orderByDesc('last_message_at')
            ->paginate(20)
            ->withQueryString();

        return view('meta.messages.index', compact('conversations', 'pages'));
    }

    /**
     * Show a single conversation thread with its sent & received messages.
     */
    public function show(Request $request, Conversation $conversation): View
    {
        $this->authorizeConversation($request, $conversation);

        $conversation->load(['socialPage', 'messages.attachments']);

        $conversation->messages()->where('is_read', false)->update(['is_read' => true]);
        $conversation->update(['unread_count' => 0]);

        // Only templates this platform actually accepts are offered, so the
        // composer never presents a send that Meta would refuse.
        $templates = $this->templates->usableOn($request->user(), $conversation->platform);

        return view('meta.messages.show', compact('conversation', 'templates'));
    }
}

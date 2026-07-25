<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Conversation;
use App\Models\SocialPage;
use Illuminate\Http\Request;

trait AuthorizesConversations
{
    /**
     * A conversation is only reachable by the user who owns the page it
     * belongs to.
     */
    protected function authorizeConversation(Request $request, Conversation $conversation): void
    {
        $ownsPage = SocialPage::query()
            ->whereKey($conversation->social_page_id)
            ->where('user_id', $request->user()->id)
            ->exists();

        abort_unless($ownsPage, 403);
    }
}

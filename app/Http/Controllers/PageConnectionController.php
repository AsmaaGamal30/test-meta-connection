<?php

namespace App\Http\Controllers;

use App\Enums\SocialPlatform;
use App\Models\SocialPage;
use App\Models\User;
use App\Services\MetaOAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PageConnectionController extends Controller
{
    public function __construct(
        private readonly MetaOAuthService $oauth
    ) {}

    public function index(Request $request)
    {
        $pages = $request->user()
            ->socialPages()
            ->withCount([
                'conversations',
                'messages as unread_messages_count' => fn ($query) => $query->where('is_read', false),
            ])
            ->latest()
            ->get();

        return view('meta.pages.index', compact('pages'));
    }

    public function connect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $request->session()->put('meta_oauth_state', $state);

        return redirect()->away($this->oauth->authorizationUrl($state));
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = $request->session()->pull('meta_oauth_state');

        if ($request->query('error')) {
            return redirect()->route('meta.pages.index')
                ->with('error', 'Connection cancelled: '.$request->query('error_description', $request->query('error')));
        }

        if (! $expectedState || $request->query('state') !== $expectedState) {
            abort(419, 'Invalid OAuth state.');
        }

        $request->validate(['code' => 'required|string']);

        $shortLivedToken = $this->oauth->exchangeCodeForUserToken($request->query('code'));
        $longLivedToken = $this->oauth->getLongLivedUserToken($shortLivedToken);
        $pages = $this->oauth->getManagedPages($longLivedToken);

        $connected = [];
        $unsubscribed = [];

        $user = $request->user();

        foreach ($pages as $page) {
            $connected[] = $this->storePage($user, SocialPlatform::Facebook, $page['id'], $page['name'], $page['access_token']);

            if (! $this->oauth->subscribePageToWebhooks($page['id'], $page['access_token'])) {
                $unsubscribed[] = $page['name'];
            }

            if ($page['instagram']) {
                $connected[] = $this->storePage(
                    $user,
                    SocialPlatform::Instagram,
                    $page['instagram']['id'],
                    $page['instagram']['username'] ?? $page['name'],
                    $page['access_token'],
                    // Instagram sends are addressed to the Page that manages
                    // the account, not to the account itself.
                    parentPageId: $page['id'],
                );
            }
        }

        $redirect = redirect()->route('meta.pages.index')
            ->with('status', count($connected).' page(s) connected successfully.');

        if ($unsubscribed !== []) {
            $redirect->with('error', 'Could not subscribe to messages for: '.implode(', ', $unsubscribed).'. These pages will not receive incoming messages.');
        }

        return $redirect;
    }

    public function destroy(Request $request, SocialPage $socialPage): RedirectResponse
    {
        abort_unless($socialPage->user_id === $request->user()->id, 403);

        $socialPage->update(['is_active' => false]);

        return redirect()->route('meta.pages.index')->with('status', 'Page disconnected.');
    }

    private function storePage(
        User $user,
        SocialPlatform $platform,
        string $pageId,
        ?string $name,
        string $accessToken,
        ?string $parentPageId = null,
    ): SocialPage {
        return SocialPage::updateOrCreate(
            ['user_id' => $user->id, 'platform' => $platform, 'page_id' => $pageId],
            [
                'name' => $name,
                'access_token' => $accessToken,
                'parent_page_id' => $parentPageId,
                'is_active' => true,
            ],
        );
    }
}

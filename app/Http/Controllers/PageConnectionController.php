<?php

namespace App\Http\Controllers;

use App\Enums\SocialPlatform;
use App\Models\SocialPage;
use App\Services\MetaOAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PageConnectionController extends Controller
{
    public function __construct(
        private readonly MetaOAuthService $oauth
    ) {
    }


    public function index()
    {
        $pages = SocialPage::query()->latest()->get();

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
                ->with('error', 'Connection cancelled: ' . $request->query('error_description', $request->query('error')));
        }

        if (!$expectedState || $request->query('state') !== $expectedState) {
            abort(419, 'Invalid OAuth state.');
        }

        $request->validate(['code' => 'required|string']);

        $shortLivedToken = $this->oauth->exchangeCodeForUserToken($request->query('code'));
        $longLivedToken = $this->oauth->getLongLivedUserToken($shortLivedToken);
        $pages = $this->oauth->getManagedPages($longLivedToken);

        $connected = [];

        foreach ($pages as $page) {
            $connected[] = $this->storePage(SocialPlatform::Facebook, $page['id'], $page['name'], $page['access_token']);

            $this->oauth->subscribePageToWebhooks($page['id'], $page['access_token']);

            if ($page['instagram']) {
                $connected[] = $this->storePage(
                    SocialPlatform::Instagram,
                    $page['instagram']['id'],
                    $page['instagram']['username'] ?? $page['name'],
                    $page['access_token'],
                );
            }
        }

        return redirect()->route('meta.pages.index')
            ->with('status', count($connected) . ' page(s) connected successfully.');
    }

    public function destroy(SocialPage $socialPage): RedirectResponse
    {
        $socialPage->update(['is_active' => false]);

        return redirect()->route('meta.pages.index')->with('status', 'Page disconnected.');
    }

    private function storePage(SocialPlatform $platform, string $pageId, ?string $name, string $accessToken): SocialPage
    {
        return SocialPage::updateOrCreate(
            ['platform' => $platform, 'page_id' => $pageId],
            ['name' => $name, 'access_token' => $accessToken, 'is_active' => true],
        );
    }
}
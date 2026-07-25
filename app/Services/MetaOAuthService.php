<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MetaOAuthService
{
    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('meta.graph_base_url') . '/' . config('meta.graph_version');
    }

    public function authorizationUrl(string $state): string
    {
        $params = http_build_query([
            'client_id' => config('meta.app_id'),
            'redirect_uri' => config('meta.redirect_uri'),
            'state' => $state,
            'response_type' => 'code',
            'scope' => implode(',', config('meta.scopes')),
        ]);

        return config('meta.oauth_dialog_url') . '/' . config('meta.graph_version') . "/dialog/oauth?{$params}";
    }

    public function exchangeCodeForUserToken(string $code): string
    {
        $response = Http::get("{$this->baseUrl}/oauth/access_token", [
            'client_id' => config('meta.app_id'),
            'client_secret' => config('meta.app_secret'),
            'redirect_uri' => config('meta.redirect_uri'),
            'code' => $code,
        ])->throw();

        return $response->json('access_token');
    }

    public function getLongLivedUserToken(string $shortLivedToken): string
    {
        $response = Http::get("{$this->baseUrl}/oauth/access_token", [
            'grant_type' => 'fb_exchange_token',
            'client_id' => config('meta.app_id'),
            'client_secret' => config('meta.app_secret'),
            'fb_exchange_token' => $shortLivedToken,
        ])->throw();

        return $response->json('access_token');
    }

    public function getManagedPages(string $longLivedUserToken): Collection
    {
        $response = Http::get("{$this->baseUrl}/me/accounts", [
            'access_token' => $longLivedUserToken,
            'fields' => 'id,name,access_token,instagram_business_account{id,username}',
        ])->throw();

        return collect($response->json('data'))->map(fn(array $page) => [
            'id' => $page['id'],
            'name' => $page['name'],
            'access_token' => $page['access_token'],
            'instagram' => isset($page['instagram_business_account'])
                ? [
                    'id' => $page['instagram_business_account']['id'],
                    'username' => $page['instagram_business_account']['username'] ?? null,
                ]
                : null,
        ]);
    }

    public function subscribePageToWebhooks(string $pageId, string $pageAccessToken): bool
    {
        $response = Http::post("{$this->baseUrl}/{$pageId}/subscribed_apps", [
            'access_token' => $pageAccessToken,
            'subscribed_fields' => implode(',', config('meta.page_subscribed_fields')),
        ]);

        if ($response->successful() && $response->json('success') === true) {
            return true;
        }

        Log::error('Failed to subscribe page to Meta webhooks', [
            'page_id' => $pageId,
            'status' => $response->status(),
            'error' => $response->json('error.message') ?? $response->body(),
        ]);

        return false;
    }
}

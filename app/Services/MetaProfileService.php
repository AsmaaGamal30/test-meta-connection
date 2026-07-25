<?php

namespace App\Services;

use App\Enums\SocialPlatform;
use App\Models\SocialPage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MetaProfileService
{
    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('meta.graph_base_url').'/'.config('meta.graph_version');
    }

    /**
     * Resolve the display name of a conversation participant (PSID for
     * Messenger, IGSID for Instagram) using the page's own access token.
     *
     * Meta only exposes the profile to the page the person messaged, and
     * the name rarely changes, so results are cached per page/participant.
     */
    public function resolveParticipantName(SocialPage $page, string $participantId): ?string
    {
        return Cache::remember(
            "meta:participant-name:{$page->id}:{$participantId}",
            config('meta.profile_cache_ttl'),
            fn (): ?string => $this->fetchParticipantName($page, $participantId)
        );
    }

    private function fetchParticipantName(SocialPage $page, string $participantId): ?string
    {
        $response = Http::get("{$this->baseUrl}/{$participantId}", [
            'access_token' => $page->access_token,
            'fields' => $page->platform === SocialPlatform::Instagram
                ? 'name,username'
                : 'first_name,last_name,name',
        ]);

        if ($response->failed()) {
            Log::warning('Failed to resolve Meta participant profile', [
                'page_id' => $page->page_id,
                'participant_id' => $participantId,
                'status' => $response->status(),
                'error' => $response->json('error.message') ?? $response->body(),
            ]);

            return null;
        }

        $profile = $response->json();

        $fullName = trim(($profile['first_name'] ?? '').' '.($profile['last_name'] ?? ''));

        return match (true) {
            filled($profile['name'] ?? null) => $profile['name'],
            filled($fullName) => $fullName,
            default => $profile['username'] ?? null,
        };
    }
}

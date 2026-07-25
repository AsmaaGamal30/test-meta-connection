<?php

namespace App\Http\Controllers\Webhook;

use App\Enums\SocialPlatform;
use App\Http\Controllers\Controller;
use App\Jobs\ProcessMetaWebhookEvent;
use App\Models\WebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class MetaWebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $mode = $request->query('hub_mode') ?? $request->query('hub.mode');
        $token = $request->query('hub_verify_token') ?? $request->query('hub.verify_token');
        $challenge = $request->query('hub_challenge') ?? $request->query('hub.challenge');

        if ($mode === 'subscribe' && hash_equals((string) config('meta.webhook_verify_token'), (string) $token)) {
            return response($challenge, 200);
        }

        return response('Forbidden', 403);
    }

    public function handle(Request $request)
    {
        $payload = $request->all();
        Log::info('Received Meta webhook payload', ['payload' => $payload]);

        $log = WebhookEvent::create([
            'platform' => $payload['object'] ?? null,
            'payload' => $payload,
            'status' => 'pending',
        ]);

        try {
            $platform = SocialPlatform::fromWebhookObject($payload['object'] ?? '');

            foreach ($payload['entry'] ?? [] as $entry) {
                $pageId = (string) ($entry['id'] ?? '');

                foreach ($entry['messaging'] ?? [] as $event) {
                    ProcessMetaWebhookEvent::dispatch($platform->value, $pageId, $event);
                }
            }
            $log->update(['status' => 'processed', 'processed_at' => now()]);
        } catch (\Throwable $e) {
            Log::error('Failed to dispatch Meta webhook processing', ['error' => $e->getMessage()]);
            $log->update(['status' => 'failed', 'error' => $e->getMessage()]);
        }

        return response()->json(['status' => 'ok'], 200);
    }
}

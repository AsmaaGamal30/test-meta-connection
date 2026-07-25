<?php

namespace App\Http\Middleware;

use App\Services\WebhookSignatureValidator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyMetaWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $validator = new WebhookSignatureValidator((string) config('meta.app_secret'));

        $isValid = $validator->isValid(
            rawBody: $request->getContent(),
            signatureHeader: $request->header('X-Hub-Signature-256'),
        );

        if (! $isValid) {
            abort(401, 'Invalid webhook signature.');
        }

        return $next($request);
    }
}

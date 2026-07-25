<?php

namespace App\Services;

class WebhookSignatureValidator
{
    public function __construct(
        private readonly string $appSecret
    ) {
    }

    /**
     * Meta signs the raw request body with the app secret (HMAC SHA-256)
     * and sends it as the X-Hub-Signature-256 header. We must hash the
     * *raw, unmodified* body — not the re-encoded array — or every
     * signature will mismatch.
     */
    public function isValid(string $rawBody, ?string $signatureHeader): bool
    {
        if (empty($signatureHeader) || empty($this->appSecret)) {
            return false;
        }

        [$algo, $signature] = array_pad(explode('=', $signatureHeader, 2), 2, '');

        if ($algo !== 'sha256' || empty($signature)) {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $this->appSecret);

        return hash_equals($expected, $signature);
    }
}

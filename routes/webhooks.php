<?php

use App\Http\Controllers\Webhook\MetaWebhookController;
use Illuminate\Support\Facades\Route;

/**
 * Meta calls a single callback URL per app, configured in the App Dashboard.
 * Both paths below are served so a dashboard still pointing at the older
 * `/api/social/message-webhook` keeps delivering rather than 404ing.
 */
foreach (['webhooks/meta', 'api/social/message-webhook'] as $path) {
    Route::prefix($path)->group(function () use ($path) {
        $suffix = $path === 'webhooks/meta' ? '' : '.legacy';

        Route::get('/', [MetaWebhookController::class, 'verify'])
            ->name('webhooks.meta.verify'.$suffix);

        Route::post('/', [MetaWebhookController::class, 'handle'])
            ->middleware('verify.meta.signature')
            ->name('webhooks.meta.handle'.$suffix);
    });
}

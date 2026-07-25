<?php

use App\Http\Controllers\Webhook\MetaWebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('webhooks/meta')->group(function () {
    Route::get('/', [MetaWebhookController::class, 'verify'])->name('webhooks.meta.verify');

    Route::post('/', [MetaWebhookController::class, 'handle'])
        ->middleware('verify.meta.signature')
        ->name('webhooks.meta.handle');
});

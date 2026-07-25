<?php

use App\Http\Controllers\PageConnectionController;
use App\Http\Controllers\Webhook\MetaWebhookController;
use Illuminate\Support\Facades\Route;


Route::prefix('webhooks/meta')->group(function () {
    Route::get('/', [MetaWebhookController::class, 'verify'])->name('webhooks.meta.verify');

    Route::post('/', [MetaWebhookController::class, 'handle'])
        ->middleware('verify.meta.signature')
        ->name('webhooks.meta.handle');
});


Route::prefix('meta/pages')->name('meta.pages.')->group(function () {
    Route::get('/', [PageConnectionController::class, 'index'])->name('index');
    Route::get('/connect', [PageConnectionController::class, 'connect'])->name('connect');
    Route::get('/callback', [PageConnectionController::class, 'callback'])->name('callback');
    Route::delete('/{socialPage}', [PageConnectionController::class, 'destroy'])->name('destroy');
});

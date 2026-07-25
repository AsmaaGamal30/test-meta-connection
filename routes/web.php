<?php

use App\Http\Controllers\ConversationController;
use App\Http\Controllers\ConversationTemplateController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\MessageTemplateController;
use App\Http\Controllers\PageConnectionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TemplatePreviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return redirect()->route('meta.pages.index');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::prefix('meta/pages')->name('meta.pages.')->group(function () {
        Route::get('/', [PageConnectionController::class, 'index'])->name('index');
        Route::get('/connect', [PageConnectionController::class, 'connect'])->name('connect');
        Route::get('/callback', [PageConnectionController::class, 'callback'])->name('callback');
        Route::delete('/{socialPage}', [PageConnectionController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('meta/messages')->name('meta.messages.')->group(function () {
        Route::get('/', [ConversationController::class, 'index'])->name('index');
        Route::get('/{conversation}', [ConversationController::class, 'show'])->name('show');
        Route::post('/{conversation}/send', [MessageController::class, 'store'])->name('send');
        Route::post('/{conversation}/send-template', [ConversationTemplateController::class, 'store'])->name('send-template');
    });

    Route::prefix('meta/templates')->name('meta.templates.')->group(function () {
        Route::get('/', [MessageTemplateController::class, 'index'])->name('index');
        Route::get('/create', [MessageTemplateController::class, 'create'])->name('create');
        Route::post('/', [MessageTemplateController::class, 'store'])->name('store');
        Route::post('/preview', TemplatePreviewController::class)->name('preview');
        Route::get('/{messageTemplate}/edit', [MessageTemplateController::class, 'edit'])->name('edit');
        Route::put('/{messageTemplate}', [MessageTemplateController::class, 'update'])->name('update');
        Route::delete('/{messageTemplate}', [MessageTemplateController::class, 'destroy'])->name('destroy');
    });
});

require __DIR__.'/auth.php';

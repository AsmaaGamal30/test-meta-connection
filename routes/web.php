<?php

use App\Http\Controllers\PageConnectionController;
use Illuminate\Support\Facades\Route;

Route::prefix('meta/pages')->name('meta.pages.')->group(function () {
    Route::get('/', [PageConnectionController::class, 'index'])->name('index');
    Route::get('/connect', [PageConnectionController::class, 'connect'])->name('connect');
    Route::get('/callback', [PageConnectionController::class, 'callback'])->name('callback');
    Route::delete('/{socialPage}', [PageConnectionController::class, 'destroy'])->name('destroy');
});

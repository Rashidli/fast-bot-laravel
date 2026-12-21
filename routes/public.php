<?php

use Illuminate\Support\Facades\Route;
use Rashidli\FastBot\Http\Controllers\FastBotController;

Route::middleware(config('fastbot.public.middleware'))->group(function () {
    $path = config('fastbot.public.path');
    Route::get($path, [FastBotController::class, 'index'])->name('fast-bot.index');
    Route::post($path, [FastBotController::class, 'submit'])
        ->middleware(array_filter([config('fastbot.public.throttle')]))
        ->name('fast-bot.submit');
});

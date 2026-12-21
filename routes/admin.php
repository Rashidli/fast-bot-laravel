<?php

use Illuminate\Support\Facades\Route;
use Rashidli\FastBot\Http\Controllers\FastBotAdminController;

Route::middleware(config('fastbot.admin.middleware'))
    ->prefix(config('fastbot.admin.prefix'))
    ->name('admin.fast-bot.')
    ->controller(FastBotAdminController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/{account}/daily', 'toggleDaily')->name('daily');
        Route::post('/{account}/start', 'start')->name('start');
        Route::post('/{account}/stop', 'stop')->name('stop');
        // Hesablar (login məlumatları)
        Route::get('/accounts/create', 'create')->name('accounts.create');
        Route::post('/accounts', 'store')->name('accounts.store');
        Route::get('/accounts/{account}/edit', 'edit')->name('accounts.edit');
        Route::post('/accounts/{account}', 'update')->name('accounts.update');
        Route::post('/accounts/{account}/delete', 'destroy')->name('accounts.destroy');
    });

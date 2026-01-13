<?php

use App\Http\Controllers\CallbackController;
use Illuminate\Support\Facades\Route;

Route::get('/callback/agreement', [CallbackController::class, 'agreement'])->name('callback.agreement');
Route::get('/callback/payment', [CallbackController::class, 'payment'])->name('callback.payment');

Route::get('/', function () {
    return view('app');
})->name('home');

Route::get('/{any}', function () {
    return view('app');
})->where('any', '.*');

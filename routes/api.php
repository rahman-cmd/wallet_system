<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
    
    Route::post('/language/switch', [LanguageController::class, 'switch']);
    
    Route::prefix('wallet')->group(function () {
        Route::get('/', [WalletController::class, 'index']);
        Route::post('/agreement/create', [WalletController::class, 'createAgreement']);
        Route::post('/agreement/execute', [WalletController::class, 'executeAgreement']);
        Route::post('/balance/add', [WalletController::class, 'addBalance']);
        Route::post('/payment/execute', [WalletController::class, 'executePayment']);
        Route::post('/refund', [WalletController::class, 'refund']);
    });
    
    Route::prefix('transactions')->group(function () {
        Route::get('/', [TransactionController::class, 'index']);
        Route::get('/statement/download', [TransactionController::class, 'downloadStatement']);
    });
});

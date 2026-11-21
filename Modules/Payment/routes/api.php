<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Payment\App\Http\Controllers\PaymentController;

/*
    |--------------------------------------------------------------------------
    | API Routes
    |--------------------------------------------------------------------------
    |
    | Here is where you can register API routes for your application. These
    | routes are loaded by the RouteServiceProvider within a group which
    | is assigned the "api" middleware group. Enjoy building your API!
    |
*/

Route::prefix('payment')->name('payment.')->group(function () {
    Route::post('/create', [PaymentController::class, 'createPayment'])
        ->name('create');
    
    Route::get('/verify', [PaymentController::class, 'verifyPayment'])
        ->name('verify');
        
    // Gateway-specific routes
    Route::post('/create/zarinpal', [PaymentController::class, 'createPayment'])
        ->name('create.zarinpal');
        
    Route::post('/create/mellat', [PaymentController::class, 'createPayment'])
        ->name('create.mellat');
});

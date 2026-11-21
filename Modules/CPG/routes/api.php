<?php

use App\Http\Middleware\ApiAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use \Modules\CPG\App\Http\Controllers\CPGController;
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

Route::middleware([ApiAuth::class])->prefix('factor')->name('factor.')->group(function () {
    Route::get('test', [CPGController::class , 'test'])->name('test');
    Route::get('userFactors', [CPGController::class , 'userFactors'])->name('userFactors');
    Route::Post('payFactors', [CPGController::class , 'payFactor'])->name('payFactor');
    Route::Post('sendPaymentOtp', [CPGController::class , 'sendPaymentOtp'])->name('sendPaymentOtp');
    Route::Post('verifyPaymentOtp', [CPGController::class , 'verifyPaymentOtp'])->name('verifyPaymentOtp');
    Route::Post('verifyPaymentOtpSimple', [CPGController::class , 'verifyPaymentOtpSimple'])->name('verifyPaymentOtpSimple');
    Route::get('testOtp', [CPGController::class , 'testOtp'])->name('testOtp');
    
    Route::get('overdue' , [CPGController::class , 'overdueInstallment'])->name('overdueInstallment');
});

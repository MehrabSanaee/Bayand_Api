<?php

use App\Http\Middleware\RoleMiddleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Panel\App\Http\Controllers\AuthController;
use Modules\Panel\App\Http\Controllers\PanelController;
use \Modules\Panel\App\Http\Controllers\UserProfileController;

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

Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('sendCode', [AuthController::class , 'sendVerificationCode']);
    Route::post('verifyCode', [AuthController::class , 'verifyCode']);
    Route::post('registerForm', [AuthController::class , 'registerForm']);
    Route::post('init', [AuthController::class , 'init']);
    Route::post('loginAsUser', [AuthController::class , 'loginAsUser']);

    //Edit phone routes 
    Route::post('changePhone/sendCode', [AuthController::class , 'changePhoneOtpSend']);
    Route::post('changePhone', [AuthController::class , 'changePhone']);
});

//! Add middleware(RoleMiddleware::class.':user')
Route::prefix('profile')->name('profile.')->group(function () {
    Route::post('verifyOtpCode', [UserProfileController::class , 'verifyCode']);
    Route::post('storeDoc', [UserProfileController::class , 'storeDoc']);
    Route::get('userData' , [UserProfileController::class , 'getUserData']);
    Route::post('storeAddress' , [UserProfileController::class , 'storeAddress']);
});

//User carts routes
Route::prefix('user')->name('user')->group(function() {
   Route::get('cards' , [PanelController::class , 'cardsList']); 
   Route::post('cards/add' , [PanelController::class , 'addCard']); 
});

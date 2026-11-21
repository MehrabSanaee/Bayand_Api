<?php

use App\Http\Middleware\ApiAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Support\App\Http\Controllers\SupportController;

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
//middleware([ApiAuth::class])->
Route::prefix('support')->name('support.')->group(function () {
    Route::get('/tickets', [SupportController::class , 'index'])->name('tickets');
    Route::post('/ticket/new', [SupportController::class , 'newTicket'])->name('new.ticket');
    Route::post('/ticket/fileUpload', [SupportController::class , 'fileUpload'])->name('fileUpload');
    Route::get('/tickets/chat/{id}' , [SupportController::class , 'chatData'])->name('chat');
    Route::post('/tickets/chat/new' , [SupportController::class , 'newMessage'])->name('newMessage');
});

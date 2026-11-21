<?php

use App\Http\Middleware\ApiAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Vendors\App\Http\Controllers\VendorsController;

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

//add middleware([ApiAuth::class])
Route::middleware([ApiAuth::class])->prefix('vendors')->name('vendors.')->group(function () {
    Route::get('/', [VendorsController::class , 'index'])->name('list');
    Route::get('/category', [VendorsController::class , 'category'])->name('category');
    Route::get('/loansName', [VendorsController::class , 'loansName'])->name('loansName');

    Route::post('/createRequest', [VendorsController::class , 'createRequest'])->name('createRequest');
    Route::post('/creditRequest' , [VendorsController::class , 'creditRequest'])->name('creditRequest');
});

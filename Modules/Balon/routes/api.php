<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Balon\App\Http\Controllers\BalonController;
use App\Http\Middleware\ApiAuth;
use Modules\Balon\App\Http\Controllers\BalonTestController;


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


Route::middleware([ApiAuth::class])->prefix('balon')->group(function () {
    Route::get('downloadContract' , [BalonController::class , 'downloadContract']);
    Route::get('loan-policies', [BalonController::class, 'getLoanPolicies']);
    Route::get('currentStep', [BalonController::class, 'currentStep']);
    Route::get('createValidationRequest', [BalonController::class, 'createValidationRequest']);
    Route::post('validationOtp', [BalonController::class, 'validationOtp']);
    Route::get('validationStatus', [BalonController::class, 'validationStatus']);
    Route::get('validationReportDetails', [BalonController::class, 'validationReportDetails']);
    Route::get('getShop', [BalonController::class, 'getShop']);
    Route::post('storeRequest' , [BalonController::class , 'sotreRequest']);
    Route::get('getRequestStatus', [BalonController::class, 'getRequestStatus']);
    Route::get('getBalonStatus', [BalonController::class, 'getBalonStatus']);
    Route::get('getLastStep', [BalonController::class, 'getLastStep']);

    Route::post('uploadFile', [BalonController::class, 'uploadFile']);
    Route::post('balonUploadFile', [BalonController::class, 'balonUploadFile']);
    Route::post('createLoan', [BalonController::class, 'createLoan']);
    Route::post('updateLoan', [BalonController::class, 'updateLoan']);
    Route::post('bayandUpdateLoan', [BalonController::class, 'bayandUpdateLoan']);
    Route::post('resendOTP' , [BalonController::class , 'resendOTP']);
    Route::post('balonValidationRequest' , [BalonController::class , 'balonValidationRequest' ]);
    Route::post('balonValidationOTP' , [BalonController::class , 'balonValidationOTP' ]);
    Route::get('requestList' , [BalonController::class , 'balonRequestList']);
    Route::post('collateral' , [BalonController::class , 'getCollateral']);
    Route::get('userFiles' , [BalonController::class , 'userFiles']);
    Route::post('storeCheckSerial' , [BalonController::class , 'storeCheckSerial']);
    Route::get('getCheckSerial' , [BalonController::class , 'getCheckSerial']);
    Route::post('sendCollateral' , [BalonController::class , 'sendCollateral']);
    Route::post('editCollateral' , [BalonController::class , 'editCollateral']);
    Route::get('getContract' , [BalonController::class , 'getContract']);
    Route::post('updateRequestStatus' , [BalonController::class , 'updateRequestStatus']);
    Route::post('storeOTP' , [BalonController::class , 'storeOTP']);
    Route::post('sendContractOtp' , [BalonController::class , 'sendContractOtp']);
    Route::get('installmentDetails' , [BalonController::class , 'installmentDetails']);
    Route::post('uploadNationalIdCard' , [BalonController::class , 'uploadNationalIdCard']);
    Route::post('deleteRequest' , [BalonController::class , 'deleteRequest']);
});

Route::prefix('balon')->group(function () {
    Route::post('/callback', [BalonController::class, 'handleCallback']);
    Route::post('/admin-upload-file', [BalonController::class, 'adminUploadFile']);
    Route::post('/admin-create-request', [BalonController::class, 'adminCreateRequest']);
    Route::post('/admin-update-request', [BalonController::class, 'adminUpdateLoan']);
    Route::get('/get-request-count', [BalonController::class, 'requestsCount']);

});

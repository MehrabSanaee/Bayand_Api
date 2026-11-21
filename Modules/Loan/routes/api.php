<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use \App\Http\Middleware\ApiAuth;
use \App\Http\Middleware\RoleMiddleware;
use \Modules\Loan\App\Http\Controllers\LoanController;
use Modules\Loan\App\Http\Controllers\LoanRequestController;
use Modules\Loan\App\Http\Controllers\UserCreditController;
use Modules\Loan\App\Http\Controllers\UserInstallmentController;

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

//! Add ApiAuth middleware (middleware([ApiAuth::class]))
//! Add Role middleware (middleware(RoleMiddleware::class.':user')))

Route::middleware([ApiAuth::class])->prefix('loan')->name('loan.')->group(function () {
    //Test  route
    Route::get('loanList', [LoanController::class , 'loanList'])->name('loanList');

    //? Loan Request routes
    Route::get('loanRequest', [LoanRequestController::class , 'loanRequest'])->name('loanRequest');
    Route::post('loanRequestStore', [LoanRequestController::class , 'loanRequestStore'])->name('loanRequestStore');
    Route::post('loanRequestList', [LoanRequestController::class , 'loanRequestList'])->name('loanRequestList');
    Route::delete('loanRequestDelete/{id}', [LoanRequestController::class , 'deleteRequest'])->name('loanRequestDelete');
    Route::post('validationOtp' , [LoanRequestController::class , 'validationOtp'])->name('validationOtp');
    Route::post('loanRequest/uploadFile' , [LoanRequestController::class , 'uploadFile'])->name('loanRequestUploadFile');
    Route::post('getLoanDoc' , [loanRequestController::class , 'getLoanDoc'])->name('getLoanDoc');
    Route::post('storeCheckSerial' , [loanRequestController::class , 'storeCheckSerial'])->name('storeCheckSerial');
    Route::get('getCheckSerial' , [loanRequestController::class , 'getCheckSerial'])->name('getCheckSerial');
    Route::post('storeVerify' , [loanRequestController::class , 'storeVerify'])->name('storeVerify');
    Route::get('loanRequest/currentStep', [LoanRequestController::class , 'currentStep'])->name('currentStep');
    Route::post('loanRequest/validationCost', [LoanRequestController::class , 'validationCost'])->name('validationCost');
    Route::post('loanRequest/infCost', [LoanRequestController::class , 'infCost'])->name('infCost');
    Route::get('loanRequest/infCostPay', [LoanRequestController::class , 'infCostPay'])->name('infCostPay');
    Route::get('loanRequest/userValidationData', [LoanRequestController::class , 'getUserValidation'])->name('getUserValidation');
    Route::get('generatePdf', [LoanRequestController::class , 'generatePdf'])->name('generatePdf');



    //? User Loans routes
    Route::get('userLoans', [LoanController::class , 'getUserLoans'])->name('userLoans');

    //? User installment routes
    Route::get('userInstallments', [UserInstallmentController::class , 'index'])->name('userInstallments');

    //? User Credit routes
    Route::get('userCredit', [UserCreditController::class , 'getUserCredit'])->name('userCredit');

    //? Validation Request routes
    Route::post('validationRequest', [LoanRequestController::class , 'sendValidationRequest'])->name('validationRequest');
    Route::post('validateRequestOtp', [LoanRequestController::class , 'validateRequestOtp'])->name('validateRequestOtp');
    Route::any('getRequestStatus', [LoanRequestController::class , 'getRequestStatus'])->name('getRequestStatus');
    Route::any('getRequestDetails', [LoanRequestController::class , 'getRequestDetails'])->name('getRequestDetails');
});

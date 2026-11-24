<?php

namespace Modules\Balon\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Modules\Balon\App\Models\SmsLogs;
use Modules\Balon\App\Services\BalonServices;
use Modules\Balon\App\Models\Balon;
use Modules\Loan\App\Services\ValidationService;
use Modules\Loan\App\Models\ValidationRequest;
use Modules\Loan\App\Models\UserValidation;
use Modules\Balon\App\Models\BalonDocs;
use Modules\Panel\App\Models\UserAddress;
use Modules\Panel\App\Models\User;
use PhpOffice\PhpWord\Writer\Word2007\Part\Rels;
use Morilog\Jalali\Jalalian;
use Modules\Balon\App\Models\BalonShop;
use Modules\Balon\App\Models\ContractOTP;
use Modules\Vendors\App\Models\Vendors;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Panel\App\Traits\CurlTrait;


use function Laravel\Prompts\error;

class BalonController extends Controller
{
    protected $baloanService;
    protected $validationService;

    use CurlTrait;

    public function __construct(BalonServices $baloanService, ValidationService $validationService)
    {
        $this->baloanService = $baloanService;
        $this->validationService = $validationService;

    }

    public function getLoanPolicies()
    {
        $policies = $this->baloanService->getLoanPolicies();

        if (!$policies) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch loan policies'
            ], 500);
        }

        $user = Auth::user();
        $policies['authVerfiy'] = true; // Default value

        if ($user && !$user->address) {
            $policies['authVerfiy'] = false;
        }

        return $policies;
    }

    public function currentStep()
    {
        $currentStep = Balon::where('user_id', Auth::id())->latest()->first('step');
        if (!$currentStep) {
            return response()->json([
                'status' => 'success',
                'current_step' => 'new'
            ]);
        }
        return response()->json([
            'status' => 'success',
            'current_step' => $currentStep->step
        ]);
    }

    public function createValidationRequest()
    {
        $phone = Auth::user()->phone;
        $national_id = Auth::user()->national_id;

        try {
            // Check if validation request already exists for this user
            $existingValidationRequest = ValidationRequest::where('user_id', Auth::user()->id)
                ->latest()
                ->first();

            if ($existingValidationRequest) {
                if ($existingValidationRequest->status == 1) {
                    // User already has a completed validation, skip OTP step
                    return response()->json([
                        'status' => 1,
                        'skip_otp' => true,
                        'message' => 'اعتبارسنجی قبلاً انجام شده است',
                        'validation_request_id' => $existingValidationRequest->id
                    ]);
                }
                // Delete existing validation request
                if ($existingValidationRequest->hash_code && ($existingValidationRequest->report_link === null || $existingValidationRequest->report_link == '') && $existingValidationRequest->create_at < now()->subHour()) {
                    $existingValidationRequest->delete();
                }
            }

            // Get the validation request data
            $response = $this->validationService->createRequest(
                $national_id, // RealPersonNationalCode
                $phone,       // MobileNumber
                null
            );

            if (!$response) {
                Log::error('Error in create validation request. data{ user phone:' . $phone );
                return response()->json([
                    'status' => 'error',
                    'message' => 'خطا در ارسال درخواست اعتبارسنجی',
                    'data' => $response
                ], 500);

            }


            //save request hash code in database
            $validationRequest = new ValidationRequest();
            $validationRequest->user_id = Auth::user()->id;
            $validationRequest->phone = $phone;
            $validationRequest->national_id = $national_id;
            $validationRequest->hash_code = $response['data'];
            $validationRequest->save();


            return response()->json([
                'status' => 'success',
                'skip_otp' => false,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطا در ارسال درخواست اعتبارسنجی: ' . $e->getMessage()
            ], 500);
        }
    }

    public function validationStatus()
    {
        $validationRequest = ValidationRequest::where('user_id', Auth::id())->latest()->first();
        $hash_code = $validationRequest->hash_code;
        $response = $this->validationService->getRequestStatus($hash_code);

        if ($response['hasError'] == false && $response['data']['reportLink']) {
            $validationRequest->status = 1;
            $validationRequest->report_link = $response['data']['reportLink'];
            $validationRequest->save();


            return response()->json(
                [
                    'status' => 'report_generated',
                    'message' => 'اعتبارسنجی با موفقیت ایجاد شد',
                    'response' => $response
                ]
            );
        }

        return response()->json(
            [
                'status' => 'wating',
                'message' => 'در انتظار دریافت اطلاعات اعتبارسنجی شما هستیم',
                'response' => $response
            ]
        );
    }

    public function validationReportDetails()
    {
        $validationRequest = ValidationRequest::where('user_id', Auth::id())->latest()->first();
        $report_link = $validationRequest->report_link;
        $response = $this->validationService->getRequestDetails($report_link);
        //save report details in database if not exist
        $userValidation = UserValidation::where('user_id', Auth::id())->latest()->first();
        if (!$userValidation) {
            $userValidation = new UserValidation();
            $userValidation->user_id = Auth::id();
        }

        if (!$userValidation->file) {
            $pdf = $this->validationService->getRequestPdf($report_link);
            // Save PDF report to server if available
            if ($pdf && isset($pdf['data'])) {
                try {
                    $content = $pdf['data'];

                    // Remove potential data URI prefix
                    if (preg_match('/^data:application\/pdf;base64,/', $content)) {
                        $content = preg_replace('/^data:application\/pdf;base64,/', '', $content);
                    }

                    // Try to base64-decode; if it fails, assume it's already binary
                    $decoded = base64_decode($content, true);
                    $binary = $decoded !== false ? $decoded : $content;

                    // Ensure destination directory exists
                    $directoryPath = public_path('/uploads/validation_reports/' . Auth::user()->national_id);
                    if (!file_exists($directoryPath)) {
                        @mkdir($directoryPath, 0755, true);
                    }

                    $filename = 'credit-report-' . time() . '.pdf';
                    $fullPath = $directoryPath . DIRECTORY_SEPARATOR . $filename;
                    @file_put_contents($fullPath, $binary);

                    // Store relative path on model
                    $relativePath = 'uploads/validation_reports/' . Auth::user()->national_id . '/' . $filename;
                    $userValidation->file = $relativePath;
                } catch (\Throwable $e) {
                    // ignore file save errors to avoid blocking flow
                }
            } else {
                Log::error('ICS PDF not find', [
                    'pdf' => $pdf,

                ]);
            }
        }


        $userValidation->rank = $response['data']['score']['risk'];
        $userValidation->score = $response['data']['score']['score'];
        $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();

        if ($response['data']['score']['score'] < 520) {    //! Change with 540
            $userValidation->confirm = 0;
            $balonRequest->status = 'validation_us_reject';
            $balonRequest->save();
        } else {
            $userValidation->confirm = 1;
            $balonRequest->step = 3;
            $balonRequest->save();
        }
        $userValidation->save();


        return response()->json(
            [
                'status' => 'success',
                'message' => 'اطلاعات اعتبارسنجی با موفقیت دریافت شد',
                'response' => $userValidation
            ]
        );
    }

    public function validationOtp(Request $request)
    {
        $otp = $request->input('code');
        //Get hash_code from database
        $validationRequest = ValidationRequest::where('user_id', Auth::id())->latest()->first();
        $hash_code = $validationRequest->hash_code;
        $response = $this->validationService->verifyRequest($hash_code, $otp);
        return response()->json($response);
    }

    public function sotreRequest(Request $request)
    {
        // Validate request data
        $validatedData = $request->validate([
            'requested_credit' => 'required|numeric',
            'payback_period' => 'required|numeric',
            'monthly_cost' => 'required|numeric',
            'monthly_installments' => 'required|numeric',
            'income_amount' => 'required|numeric',
            'store_id' => 'required|numeric',
            'payment_installment' => 'required|numeric',
            'occupation_type' => 'required|string'
        ]);

        // Enforce the bank's loan ceiling/floor and allowed dues
        $policyError = $this->baloanService->validateAgainstPolicies(
            $validatedData['requested_credit'],
            $validatedData['payback_period']
        );
        if ($policyError) {
            return response()->json([
                'status' => 'error',
                'message' => $policyError,
            ], 422);
        }

        $oldRequest = Balon::where('user_id', Auth::id())->latest()->first();
        $oldRequest->requested_credit = $validatedData['requested_credit'];
        $oldRequest->payback_period = $validatedData['payback_period'];
        $oldRequest->monthly_cost = $validatedData['monthly_cost'];
        $oldRequest->monthly_installments = $validatedData['monthly_installments'];
        $oldRequest->income_amount = $validatedData['income_amount'];
        $oldRequest->shop_id = $validatedData['store_id'];
        $oldRequest->payment_installment = $validatedData['payment_installment'];
        $oldRequest->occupation_type = $validatedData['occupation_type'];
        $oldRequest->step = 4;
        $oldRequest->save();

        return response()->json([
            'status' => 'success',
            'message' => 'درخواست با موفقیت ثبت شد',
        ]);


    }

    public function uploadFile(Request $request)
    {
        // Validate request data
        $validatedData = $request->validate([
            'image' => 'required|file|max:6000', // Max 6MB file size
            'type' => 'required|string'
        ]);

        $file = $request->file('image');
        $type = $request->input('type');

        // Save a local copy before uploading to external service
        $extension = $file->getClientOriginalExtension();
        $safeType = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$type);
        $fileName = time() . '_' . ($safeType ?: 'file') . '.' . $extension;
        $directoryPath = public_path('/uploads/balonDocs/' . Auth::user()->national_id);
        if (!file_exists($directoryPath)) {
            mkdir($directoryPath, 0755, true);
        }
        // Copy instead of move to keep the original UploadedFile for remote upload
        @copy($file->getRealPath(), $directoryPath . DIRECTORY_SEPARATOR . $fileName);
        $localRelativePath = 'uploads/balonDocs/' . Auth::user()->national_id . '/' . $fileName;

        // If uploading national id card, DO NOT send to external service. Store only locally
//        if ($type === 'national_id_card') {
//            $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();
//            $balonDocs = new BalonDocs();
//            $balonDocs->balon_request_id = $balonRequest ? $balonRequest->id : null;
//            $balonDocs->user_id = Auth::id();
//            $balonDocs->type = $type;
//            $balonDocs->uuid = '---'; // no remote uuid
//            $balonDocs->file = '---'; // keep local path for reference
//            $balonDocs->local_file = $localRelativePath;
//            $balonDocs->save();
//
//            return response()->json([
//                'status' => 'success',
//                'message' => 'فایل کارت ملی فقط روی سرور ذخیره شد',
//                'file' => $balonDocs->file
//            ]);
//        }

        // Upload to external service (for other types)
//        $result = $this->baloanService->uploadFile($file);
//        if (!$result) {
//            return response()->json([
//                'status' => 'error',
//                'message' => 'خطا در آپلود فایل',
//                'data' => $file
//            ], 500);
//        }

        $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();
        $balonDocs = new BalonDocs();
        $balonDocs->balon_request_id = $balonRequest->id;
        $balonDocs->user_id = Auth::id();
        $balonDocs->type = $type;
        $balonDocs->uuid = '---';
        $balonDocs->file = '---';
        $balonDocs->local_file = $localRelativePath;
        $balonDocs->save();

        return response()->json([
            'status' => 'success',
            'message' => 'فایل با موفقیت آپلود شد',
            'file' => $balonDocs->file
        ]);
    }

    public function createLoan(Request $request)
    {
        try {
            // جلوگیری از ایجاد همزمان با لاک
            $lock = Cache::lock('loan-create-' . Auth::id(), 10);

            if (!$lock->get()) {
                Log::warning('Duplicate loan create attempt blocked due to active lock', [
                    'user_id' => Auth::id()
                ]);
                return response()->json([
                    'status' => 'error',
                    'message' => 'لطفاً چند لحظه صبر کنید و دوباره تلاش کنید.'
                ], 429);
            }

            try {
                DB::beginTransaction();

                // Validate the request data
                $validatedData = $request->validate([
                    'province' => 'required|string',
                    'city' => 'required|string',
                    'address' => 'required|string',
                    'postal_code' => 'required',
                    'residency_type' => 'required|string',
                    'home_phone' => 'required|string',
                    'occupation_title' => 'required|string',
                    'occupation_type' => 'required|string',
                ]);

                // Get the current balon request
                $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();

                if (!$balonRequest) {
                    DB::rollBack();
                    return response()->json([
                        'status' => 'error',
                        'message' => 'درخواست وام یافت نشد'
                    ], 404);
                }

                // Prevent duplicate loan creation
                if (!empty($balonRequest->uuid)) {
                    Log::warning('Duplicate loan create prevented: loan already exists for user', [
                        'user_id' => Auth::id(),
                        'existing_uuid' => $balonRequest->uuid
                    ]);
                    DB::rollBack();
                    return response()->json([
                        'status' => 'success',
                        'message' => 'پرونده وام از قبل ایجاد شده است.',
                        'data' => [
                            'uuid' => $balonRequest->uuid,
                            'plan_detail' => [
                                'total_payback' => $balonRequest->total_payback,
                                'monthly_installment_amount' => $balonRequest->balon_installment,
                            ],
                        ]
                    ]);
                }

                // Update balon request with new information
                $balonRequest->residency_type = $validatedData['residency_type'];
                $balonRequest->home_phone = $validatedData['home_phone'];
                $balonRequest->occupation_title = $validatedData['occupation_title'];
                $balonRequest->occupation_type = $validatedData['occupation_type'];
                $balonRequest->save();

                $address = new UserAddress();
                $address->province = $validatedData['province'];
                $address->city = $validatedData['city'];
                $address->street = $validatedData['address'];
                $address->postal_code = $validatedData['postal_code'];
                $address->status = 0;
                $address->save();

                // Update user's address reference
                $user = User::where('id', Auth::user()->id)->first();
                $user->address = $address->id;
                $user->save();

//                //Get user uploaded files
//                $income_account_print = BalonDocs::where('user_id', Auth::user()->id)
//                    ->where('type', 'income_account_print')
//                    ->select('uuid')
//                    ->first();
//                $occupation_proof = BalonDocs::where('user_id', Auth::user()->id)
//                    ->where('type', 'occupation_proof')
//                    ->select('uuid')
//                    ->first();
//                $income_cheque = BalonDocs::where('user_id', Auth::user()->id)
//                    ->where('type', 'income_cheque')
//                    ->select('uuid')
//                    ->first();
//
//                if (!$income_account_print || !$income_cheque) {
//                    DB::rollBack();
//                    return response()->json([
//                        'status' => 'error',
//                        'message' => 'لطفا تمام مدارک مورد نیاز را آپلود کنید'
//                    ], 400);
//                }
//
//
//                $balonData = [
//                    "phone_number" => Auth::user()->phone,
//                    "national_identifier" => Auth::user()->national_id,
//                    "birth_date" => Jalalian::fromFormat('Y/m/d', Auth::user()->brith_date)->toCarbon()->format('Y-m-d'),
//                    "amount" => ($balonRequest->requested_credit / 10),
//                    "loan_due" => $balonRequest->payback_period,
//                    "residency_type" => $validatedData['residency_type'],
//                    "home_phone_number" => str_replace('-', '', $validatedData['home_phone']),
//                    "income_amount" => $balonRequest->income_amount,
//                    "occupation_type" => $validatedData['occupation_type'],
//                    "occupation_title" => $validatedData['occupation_title'],
//                    "monthly_cost" => $balonRequest->monthly_cost,
//                    "monthly_installments" => $balonRequest->monthly_installments,
//                    // referralfamily_set حذف شد
//                    "residence_address" => [
//                        "province" => $validatedData['province'],
//                        "city" => $validatedData['city'],
//                        "address" => $validatedData['address'],
//                        "postal_code" => $validatedData['postal_code']
//                    ],
//                    "income_account_print" => $income_account_print->uuid,
//                    "income_cheque" => $income_cheque->uuid,
//                    "occupation_proof" => $occupation_proof->uuid ?? null,
//                ];
//
//
//                $response = $this->baloanService->createRequest($balonData);
//
//                if (!isset($response['uuid'])) {
//                    DB::rollBack();
//                    return response()->json($response);
//                }
//
//                $balonRequest->step = 5;
//                $balonRequest->uuid = $response['uuid'];
//                $balonRequest->total_payback = $response['plan_detail']['total_payback'];
//                $balonRequest->balon_installment = $response['plan_detail']['monthly_installment_amount'];
                $balonRequest->bayand_confirm = 'waiting';
                $balonRequest->save();

                DB::commit();

                //send sms to user
                $this->sendSMS('09102688960', 'درخواست جدیدی در بایند ثبت شد. بررسی شود.');

                return response()->json([
                    'status' => 'success',
                    'message' => 'پرونده وام با موفقیت ایجاد شد.',
                ]);
            } finally {
                optional($lock)->release();
            }
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'خطا در ثبت اطلاعات: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getShop()
    {
        $shops = Vendors::orderBy('created_at', 'desc')->get();
        return response()->json([
            'status' => 'success',
            'message' => 'لیست فروشگاه ها با موفقیت دریافت شد',
            'shops' => $shops
        ]);

    }

    public function resendOTP()
    {
        $validationRequest = ValidationRequest::where('user_id', Auth::id())->latest()->first();
        $hash_code = $validationRequest->hash_code;
        $response = $this->validationService->resendOTP($hash_code);
        return response()->json($response);
    }

    public function balonValidationRequest()
    {
        // Get the current balon request
        $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();
        if (!$balonRequest->uuid) {
            return response()->json([
                'status' => 'error',
                'message' => 'پرونده وام دریافت نشد. با پشتیبانی تماس حاصل فرمایید.',
            ]);
        }

        $response = $this->baloanService->validationRequest($balonRequest->uuid);

        return response()->json($response);
    }

    public function balonValidationOTP(Request $request)
    {
        // return response()->json([
        //     'status' => 'approved',
        //     'message' => 'تست پاسخ درست! پاک شود',
        // ]);

        try {

            // Get the current balon request
            $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();

            if (!$balonRequest->uuid) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'پرونده وام دریافت نشد. با پشتیبانی تماس حاصل فرمایید.',
                ]);
            }


            // Verify OTP using BalonServices
            $response = $this->baloanService->verifyValdationOTP($balonRequest->uuid, $request['otp']);

            if ($response['status'] !== 'success') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'خطا در ارتباط با سرویس وام. لطفا کمی بعد تلاش کنید',
                    'uuid' => $balonRequest->uuid,
                    'otp' => $request['otp']
                ], 500);
            }


            return response()->json($response);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطا در تایید کد: ' . $e->getMessage()
            ], 500);
        }
    }

    public function balonRequestList()
    {
        $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();

        return response()->json($balonRequest);
    }

    public function getCollateral()
    {
        $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();

        if (!$balonRequest || !$balonRequest->uuid) {
            return response()->json([
                'status' => 'error',
                'message' => 'پرونده وام یافت نشد'
            ], 404);
        }


        $response = $this->baloanService->getLoanCollateral($balonRequest->uuid);
        $response['cheque_number'] = $balonRequest->check_serial;

        return response()->json([
            'status' => 'success',
            'message' => 'اطلاعات وثیقه با موفقیت دریافت شد',
            'data' => $response
        ]);
    }

    public function userFiles()
    {
        $userFiles = BalonDocs::where('user_id', Auth::id())->get();
        return response()->json([
            'status' => 'success',
            'message' => 'فایل های کاربر با موفقیت دریافت شد',
            'files' => $userFiles
        ]);
    }

    public function storeCheckSerial(Request $request)
    {
        $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();
        $balonRequest->check_serial = $request->input('serial');
        $balonRequest->save();
        return response()->json([
            'status' => 'success',
            'message' => 'سریال با موفقیت ثبت شد',
        ]);
    }

    public function getCheckSerial()
    {
        $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();
        return response()->json([
            'status' => 'success',
            'message' => 'سریال با موفقیت دریافت شد',
            'serial' => $balonRequest->check_serial
        ]);
    }

    public function sendCollateral(Request $request)
    {

        $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();
        $check_file = BalonDocs::where('user_id', Auth::id())->where('type', 'checkFront')->latest()->first();
        //Upload check in balon service and get uuid
        try {
            // Fetch the file from the URL
            $fileContent = file_get_contents($check_file['local_file']);
            if (!$fileContent) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'خطا در دریافت فایل از URL'
                ], 500);
            }

            // Get file extension from URL
            $pathInfo = pathinfo(parse_url($check_file['local_file'], PHP_URL_PATH));
            $extension = $pathInfo['extension'] ?? 'jpg';

            // Create a temporary file
            $safeType = preg_replace('/[^a-zA-Z0-9_-]/', '', 'checkFront');
            $fileName = time() . '_' . ($safeType ?: 'file') . '.' . $extension;
            $tempPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $fileName;
            file_put_contents($tempPath, $fileContent);

            // Create UploadedFile instance
            $uploadedFile = new \Illuminate\Http\UploadedFile(
                $tempPath,
                $fileName,
                mime_content_type($tempPath),
                null,
                true
            );

            // Upload to external service
            $result = $this->baloanService->uploadFile($uploadedFile);
            if (!$result) {
                unlink($tempPath); // Clean up temp file
                return response()->json([
                    'status' => 'error',
                    'message' => 'خطا در آپلود فایل به سرویس خارجی',
                    'balon_response' => $result
                ], 500);
            }

            // Save to database
            $balonDocs = BalonDocs::where('user_id', Auth::id())->where('type', 'checkFront')->latest()->first();

            if (!$balonDocs) {
                unlink($tempPath); // Clean up temp file
                return response()->json([
                    'status' => 'error',
                    'message' => 'رکورد BalonDocs یافت نشد'
                ], 404);
            }

            $balonDocs->uuid = $result['uuid'];
            $balonDocs->file = $result['file'];
            $balonDocs->save();

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطا در پردازش فایل: ' . $e->getMessage()
            ], 500);
        }
        $check = [
            'cheque_number' => $balonRequest->check_serial,
            'cheque_image' => $result['uuid']
        ];
        $response = $this->baloanService->sendCollateral($balonRequest->uuid, $check);

        if (!$response) {
            return response()->json([
                'status' => 'error',
                'message' => $response
            ]);
        }
        $balonRequest->status = 'cheque_image_need_verification';
        $balonRequest->save();
        return response()->json([
            'status' => 'success',
            'response' => $response
        ]);
    }

    public function editCollateral(Request $request)
    {
        $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();
        if (!$balonRequest || !$balonRequest->uuid) {
            return response()->json([
                'status' => 'error',
                'message' => 'درخواست وام یافت نشد'
            ], 404);
        }

        // تبدیل need_correction به آرایه
        $needCorrectionArray = [];
        if (!empty($balonRequest->need_correction)) {
            if (is_string($balonRequest->need_correction) && (
                    (substr($balonRequest->need_correction, 0, 1) === '[' && substr($balonRequest->need_correction, -1) === ']') ||
                    (substr($balonRequest->need_correction, 0, 1) === '{' && substr($balonRequest->need_correction, -1) === '}')
                )) {
                $decoded = json_decode($balonRequest->need_correction, true);
                if (is_array($decoded)) {
                    $needCorrectionArray = $decoded;
                }
            } else {
                $needCorrectionArray = array_map('trim', explode(',', $balonRequest->need_correction));
            }
        }

        // فقط فیلدهای مورد نیاز را جمع‌آوری کن
        $data = [];
        foreach ($needCorrectionArray as $field) {
            if ($field === 'cheque_number' && $request->has('serial')) {
                $data['cheque_number'] = $request->input('serial');
            }
            if ($field === 'cheque_image') {
                $check_file = BalonDocs::where('user_id', Auth::id())->where('type', 'checkFront')->latest()->first();
                try {
                    // Fetch the file from the URL
                    $fileContent = file_get_contents($check_file['local_file']);
                    if (!$fileContent) {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'خطا در دریافت فایل از URL'
                        ], 500);
                    }

                    // Get file extension from URL
                    $pathInfo = pathinfo(parse_url($check_file['local_file'], PHP_URL_PATH));
                    $extension = $pathInfo['extension'] ?? 'jpg';

                    // Create a temporary file
                    $safeType = preg_replace('/[^a-zA-Z0-9_-]/', '', 'checkFront');
                    $fileName = time() . '_' . ($safeType ?: 'file') . '.' . $extension;
                    $tempPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $fileName;
                    file_put_contents($tempPath, $fileContent);

                    // Create UploadedFile instance
                    $uploadedFile = new \Illuminate\Http\UploadedFile(
                        $tempPath,
                        $fileName,
                        mime_content_type($tempPath),
                        null,
                        true
                    );

                    // Upload to external service
                    $result = $this->baloanService->uploadFile($uploadedFile);
                    if (!$result) {
                        unlink($tempPath); // Clean up temp file
                        return response()->json([
                            'status' => 'error',
                            'message' => 'خطا در آپلود فایل به سرویس خارجی',
                            'balon_response' => $result
                        ], 500);
                    }

                    // Save to database
                    $balonDocs = BalonDocs::where('user_id', Auth::id())->where('type', 'checkFront')->latest()->first();

                    if (!$balonDocs) {
                        unlink($tempPath); // Clean up temp file
                        return response()->json([
                            'status' => 'error',
                            'message' => 'رکورد BalonDocs یافت نشد'
                        ], 404);
                    }

                    $balonDocs->uuid = $result['uuid'];
                    $balonDocs->file = $result['file'];
                    $balonDocs->save();

                } catch (\Exception $e) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'خطا در پردازش فایل: ' . $e->getMessage()
                    ], 500);
                }

                if ($check_file) {
                    $data['cheque_image'] = $result['uuid'];
                }
            }
            // اگر فیلدهای دیگری هم ممکن است باشد، اینجا اضافه کنید
        }


        $response = $this->baloanService->editCollateral($balonRequest->uuid, $data);

        if ($response) {
            $balonRequest->status = 'cheque_image_need_verification';
            $balonRequest->save();
            return response()->json([
                'status' => 'success',
                'message' => 'مدارک با موفقیت ارسال شد. پس از تایید چک توسط تامین‌کننده، به مرحله بعد هدایت خواهید شد.'
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => $response['message'] ?? 'خطا در ارسال مدارک. لطفا دوباره تلاش کنید.'
        ], 500);
    }

    public function getContract()
    {
        try {
            $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();

            if (!$balonRequest || !$balonRequest->uuid) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'پرونده وام یافت نشد'
                ], 404);
            }

            $response = $this->baloanService->getContract($balonRequest->uuid);
            // شبیه‌سازی پاسخ سرویس
            //  $response = [
            //     'contract_pdf_file' => [
            //         'uuid' => '514f4437-de73-4f56-a589-609eafabe0de',
            //         'file' => 'https://s3.ir-thr-at1.arvanstorage.com/staging-baloan-user-uploads/users/1ba75598-24a6-4958-aeae-3db753fc9bd1/8d696dbe-2a21-4bd9-be63-b473cbbd5d7b.png?AWSAccessKeyId=71337362-374e-40e6-850a-27de1397d3e2&Signature=2tchHWjEakJUfCWEKh9EsUDSjIs%3D&Expires=1749243551'
            //     ],
            //     'is_agreed_by_user' => false,
            //     'status' => 'success'
            // ];
            // if ($response['status'] && $response['status'] === 'error') {
            //     return response()->json([
            //         'status' => 'error',
            //         'message' => $response['message']
            //     ], 500);
            // }


            return response()->json([
                'status' => 'success',
                'message' => 'قرارداد با موفقیت دریافت شد',
                'data' => $response
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطا در دریافت قرارداد: ' . $e->getMessage()
            ], 500);
        }
    }

    public function downloadContract()
    {
        try {
            $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();

            if (!$balonRequest || !$balonRequest->uuid) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'پرونده وام یافت نشد'
                ], 404);
            }

            $response = $this->baloanService->getContract($balonRequest->uuid);

            if (!isset($response['contract_pdf_file']['file'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'فایل قرارداد یافت نشد'
                ], 404);
            }

            // دریافت فایل از S3
            $fileContent = file_get_contents($response['contract_pdf_file']['file']);

            if (!$fileContent) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'خطا در دریافت فایل'
                ], 500);
            }

            // تنظیم هدرهای مناسب برای دانلود
            return response($fileContent, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="contract.pdf"',
                'Content-Length' => strlen($fileContent)
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطا در دانلود قرارداد: ' . $e->getMessage()
            ], 500);
        }
    }

    public function sendContractOtp()
    {
        // Get the current balon request
        $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();
        if (!$balonRequest->uuid) {
            return response()->json([
                'status' => 'error',
                'message' => 'پرونده وام دریافت نشد. با پشتیبانی تماس حاصل فرمایید.',
            ]);
        }

        $response = $this->baloanService->contractOTP($balonRequest->uuid);

        // Check if response has a status key with value 200
        if ($response) {
            return response()->json(['status' => 'success']);
        }

        return response()->json($response);
    }

    public function getRequestStatus()
    {
        $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();

        if (!$balonRequest) {
            return response()->json([
                'status' => 'error',
                'message' => 'درخواست وام یافت نشد'
            ], 404);
        }

        // Get user address
        $address = UserAddress::where('id', Auth::user()->address)->first();

        // تبدیل need_correction به آرایه اگر رشته باشد
        $needCorrectionArray = [];
        if (!empty($balonRequest->need_correction)) {
            // اگر رشته JSON باشد
            if (is_string($balonRequest->need_correction) && (
                    (substr($balonRequest->need_correction, 0, 1) === '[' && substr($balonRequest->need_correction, -1) === ']') ||
                    (substr($balonRequest->need_correction, 0, 1) === '{' && substr($balonRequest->need_correction, -1) === '}')
                )) {
                $decoded = json_decode($balonRequest->need_correction, true);
                if (is_array($decoded)) {
                    $needCorrectionArray = $decoded;
                }
            } else {
                // فرض بر این که با کاما جدا شده است
                $needCorrectionArray = array_map('trim', explode(',', $balonRequest->need_correction));
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'وضعیت درخواست با موفقیت دریافت شد',
            'data' => [
                'status' => $balonRequest->status,
                'step' => $balonRequest->step,
                'is_verified' => Auth::user()->auth_level === 1,
                'is_reject' => Auth::user()->auth_level === 3,
                'reason' => $balonRequest->reason,
                'need_correction' => $needCorrectionArray,
                'amount' => $balonRequest->requested_credit,
                'loan_due' => $balonRequest->payback_period,
                'monthly_cost' => $balonRequest->monthly_cost,
                'monthly_installments' => $balonRequest->monthly_installments,
                'income_amount' => $balonRequest->income_amount,
                'province' => $address ? $address->province : null,
                'city' => $address ? $address->city : null,
                'address' => $address ? $address->street : null,
                'postal_code' => $address ? $address->postal_code : null,
                'residency_type' => $balonRequest->residency_type,
                'home_phone' => $balonRequest->home_phone,
                'occupation_type' => $balonRequest->occupation_type,
                'occupation_title' => $balonRequest->occupation_title,
                'income_account_print' => $balonRequest->income_account_print,
                'income_cheque' => $balonRequest->income_cheque,
                'occupation_proof' => $balonRequest->occupation_proof,
                'bayand_confirm' => $balonRequest->bayand_confirm,
                'bayand_reason' => $balonRequest->bayand_reason,
            ]
        ]);
    }

    public function getBalonStatus()
    {
        $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();
        $response = $this->baloanService->getBalonStatus($balonRequest->uuid);
        if (!$balonRequest) {
            return response()->json([
                'status' => 'error',
                'message' => 'درخواست وام یافت نشد'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'وضعیت درخواست با موفقیت دریافت شد',
            'data' => [
                'status' => $balonRequest->status,
                'step' => $balonRequest->step,
                'response' => $response
            ]
        ]);
    }

    public function updateRequestStatus(Request $request)
    {
        $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();

        if (!$balonRequest) {
            return response()->json([
                'status' => 'error',
                'message' => 'درخواست وام یافت نشد'
            ], 404);
        }

        $otpVerify = $this->baloanService->verifyContractOtp($balonRequest->uuid, $request['otp']);

        // If service indicates any error (e.g., not_found, incorrect_otp_code, etc.),
        // return the exact message to the frontend (step 7) without changing status.
        if (isset($otpVerify['status']) && $otpVerify['status'] === 'error') {
            return response()->json([
                'status' => 'error',
                'message' => $otpVerify['message'] ?? 'خطا در تایید کد',
                'message_code' => $otpVerify['message_code'] ?? null,
                'errors' => $otpVerify['errors'] ?? null,
            ]);
        }

        // On success, proceed
        $balonRequest->status = 'wait_pay';
        $balonRequest->save();
        return response()->json([
            'status' => 'success',
            'message' => 'وضعیت درخواست با موفقیت به‌روزرسانی شد'
        ]);
    }

    public function handleCallback(Request $request)
    {
        $callbackData = $request->all();

        // ارسال به سرویس callback
        $result = $this->baloanService->handleCallback($callbackData);

        return response()->json([
            'status' => 'success',
            'message' => 'Callback processed successfully',
            'callback_data' => $callbackData,
            'result' => $result
        ]);
    }

    public function updateLoan(Request $request)
    {
        $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();
        if (!$balonRequest || !$balonRequest->uuid) {
            return response()->json([
                'status' => 'error',
                'message' => 'درخواست وام یافت نشد'
            ], 404);
        }

        // تبدیل need_correction به آرایه
        $needCorrectionArray = [];
        if (!empty($balonRequest->need_correction)) {
            if (is_string($balonRequest->need_correction) && (
                    (substr($balonRequest->need_correction, 0, 1) === '[' && substr($balonRequest->need_correction, -1) === ']') ||
                    (substr($balonRequest->need_correction, 0, 1) === '{' && substr($balonRequest->need_correction, -1) === '}')
                )) {
                $decoded = json_decode($balonRequest->need_correction, true);
                if (is_array($decoded)) {
                    $needCorrectionArray = $decoded;
                }
            } else {
                $needCorrectionArray = array_map('trim', explode(',', $balonRequest->need_correction));
            }
        }


        // داده‌های جدید را فقط برای فیلدهای مورد نیاز جمع‌آوری کن
        $updateData = [];
        $residenceAddressData = [];

        foreach ($needCorrectionArray as $field) {
            // Handle residence_address fields
            if (strpos($field, 'residence_address.') === 0) {
                $addressField = str_replace('residence_address.', '', $field);
                if ($request->has($addressField)) {
                    $residenceAddressData[$addressField] = $request->input($addressField);
                }
            } else {
                // Handle other fields
                if ($request->has($field)) {
                    $updateData[$field] = $request->input($field);
                } else {
                    if ($field === 'amount') {
                        $updateData[$field] = ($balonRequest->requested_credit / 10); // Convert to Toman
                    } else if ($field === 'loan_due') {
                        $updateData[$field] = $balonRequest->payback_period;
                    } else if ($field === 'occupation_type') {
                        $updateData[$field] = $balonRequest->occupation_type;
                    } else if ($field === 'income_account_print' || $field === 'income_cheque' || $field === 'occupation_proof') {
                        $doc = BalonDocs::where('type', $field)->latest()->first();
                        if ($doc) {
                            $updateData[$field] = $doc->uuid;
                        }
                    }
                }
            }
        }

        // Add residence_address to updateData if there are address fields to update
        if (!empty($residenceAddressData)) {
            $updateData['residence_address'] = $residenceAddressData;
        }


        // ارسال داده‌ها به سرویس
        $response = $this->baloanService->updateLoan($balonRequest->uuid, $updateData);
        Log::Info('Balon responce for updating loan request', [
            'response' => $response,
            'request_data' => $updateData
        ]);
        // اگر response 200 باشد
        if ($response['uuid']) {
            $balonRequest->status = 'loan_updated';
            $balonRequest->step = 5;
            $balonRequest->total_payback = $response['plan_detail']['total_payback'];
            $balonRequest->balon_installment = $response['plan_detail']['monthly_installment_amount'];
            $balonRequest->save();
            return response()->json([
                'status' => 'success',
                'message' => 'درخواست اصلاح با موفقیت ارسال شد.',
                'response' => $response
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'درخواست اصلاح با موفقیت ارسال نشد. خطا در ارتباط با سرویس',
            'response' => $response
        ]);


    }

    public function getLastStep()
    {
        $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();
        return response()->json([
            'status' => 'success',
            'status' => $balonRequest->status,
            'step' => $balonRequest->step,
            'need_correction' => $balonRequest->need_correction,
            'reason' => $balonRequest->cheque_reason
        ]);
    }

    public function storeOTP(Request $request)
    {
        $userOTP = ContractOTP::where('user_id', Auth::id())->latest()->first();
        if (!$userOTP) {
            $userOTP = new ContractOTP();
            $userOTP->user_id = Auth::id();
        }
        $userOTP->otp = $request['code'];
        $userOTP->save();
        return response()->json([
            'status' => 'success',
        ]);
    }

    public function installmentDetails()
    {
        $balonRequest = Balon::where('user_id', Auth::id())
            ->select('payment_installment', 'balon_installment', 'requested_credit', 'total_payback', 'payback_period')
            ->latest()
            ->first();

        if (!$balonRequest) {
            return response()->json([
                'status' => 'error',
                'message' => 'No record found'
            ], 404);
        }

        $multiplier = $balonRequest->payback_period == 18 ? 1.17 : 1.13;

        $bankGeneratedAmount = (int) floor($balonRequest->requested_credit * $multiplier);

        return response()->json([
            'status' => 'success',
            'payment_installment' => $balonRequest->payment_installment,
            'balon_installment' => $balonRequest->balon_installment,
            'loan_amount' => $balonRequest->requested_credit,
            'total_payback' => $balonRequest->total_payback,
            'payback_period' => $balonRequest->payback_period,
            'bank_generated_amount' => $bankGeneratedAmount,
        ]);
    }


    public function deleteRequest()
    {
        try {
            $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();

            if (!$balonRequest) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'درخواست وامی یافت نشد'
                ], 404);
            }

            if ((int)$balonRequest->step > 4) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'در این مرحله امکان حذف درخواست وجود ندارد'
                ], 400);
            }

            $balonRequest->deleted = 1;
            $balonRequest->save();

            return response()->json([
                'status' => 'success',
                'message' => 'درخواست با موفقیت حذف شد'
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطا در حذف درخواست: ' . $e->getMessage()
            ], 500);
        }
    }

    public function adminUploadFile(Request $request)
    {
        // Handle file URL upload (from admin panel)
        $validatedData = $request->validate([
            'file_url' => 'required|url',
            'type' => 'required|string',
            'user_id' => 'required|string',
            'balon_request_id' => 'required|string'
        ]);

        $fileUrl = $request->input('file_url');
        $type = $request->input('type');
        $userId = $request->input('user_id');
        $balonRequestId = $request->input('balon_request_id');

        try {
            // Fetch the file from the URL
            $fileContent = file_get_contents($fileUrl);
            if (!$fileContent) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'خطا در دریافت فایل از URL'
                ], 500);
            }

            // Get file extension from URL
            $pathInfo = pathinfo(parse_url($fileUrl, PHP_URL_PATH));
            $extension = $pathInfo['extension'] ?? 'jpg';

            // Create a temporary file
            $safeType = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$type);
            $fileName = time() . '_' . ($safeType ?: 'file') . '.' . $extension;
            $tempPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $fileName;
            file_put_contents($tempPath, $fileContent);

            // Create UploadedFile instance
            $uploadedFile = new \Illuminate\Http\UploadedFile(
                $tempPath,
                $fileName,
                mime_content_type($tempPath),
                null,
                true
            );

            // Upload to external service
            $result = $this->baloanService->uploadFile($uploadedFile);
            if (!$result) {
                unlink($tempPath); // Clean up temp file
                return response()->json([
                    'status' => 'error',
                    'message' => 'خطا در آپلود فایل به سرویس بالون',
                    'balon_response' => $result
                ], 500);
            }

            // Save to database
            $balonDocs = BalonDocs::where('balon_request_id', $balonRequestId)->where('user_id', $userId)->where('type', $type)->latest()->first();

            if (!$balonDocs) {
                unlink($tempPath); // Clean up temp file
                return response()->json([
                    'status' => 'error',
                    'message' => 'رکورد BalonDocs یافت نشد'
                ], 404);
            }

            $balonDocs->uuid = $result['uuid'];
            $balonDocs->file = $result['file'];
            $balonDocs->save();

            return response()->json([
                'status' => 'success',
                'message' => 'فایل با موفقیت آپلود شد'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطا در پردازش فایل: ' . $e->getMessage()
            ], 500);
        }
    }

    public function adminCreateRequest(Request $request)
    {
        $validatedData = $request->validate([
            'user_id' => 'required|string',
            'balon_request_id' => 'required|string'
        ]);

        $userId = $request->input('user_id');
        $user = User::where('id', $userId)->first();
        $balonRequestId = $request->input('balon_request_id');

        $balonRequest = Balon::where('id', $balonRequestId)->where('user_id', $userId)->first();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'کاربر یافت نشد'
            ], 404);
        }

        if (!$balonRequest) {
            return response()->json([
                'status' => 'error',
                'message' => 'درخواست وام یافت نشد'
            ], 404);
        }

        // create request in balon service
        try {
            // prevent duplicate request
            $lock = Cache::lock('loan-create-' . Auth::id(), 10);

            if (!$lock->get()) {
                Log::warning('Duplicate loan create attempt blocked due to active lock', [
                    'user_id' => $userId
                ]);
                return response()->json([
                    'status' => 'error',
                    'message' => 'لطفاً چند لحظه صبر کنید و دوباره تلاش کنید.'
                ], 429);
            }

            try {
                DB::beginTransaction();

                if (!$balonRequest) {
                    DB::rollBack();
                    return response()->json([
                        'status' => 'error',
                        'message' => 'درخواست وام یافت نشد'
                    ], 404);
                }

                // prevent duplicate request if already has uuid
                if (!empty($balonRequest->uuid)) {
                    Log::warning('Duplicate loan create prevented: loan already exists for user', [
                        'user_id' => $userId,
                        'existing_uuid' => $balonRequest->uuid
                    ]);
                    DB::rollBack();
                    return response()->json([
                        'status' => 'success',
                        'message' => 'پرونده وام از قبل ایجاد شده است.',
                        'data' => [
                            'uuid' => $balonRequest->uuid,
                            'plan_detail' => [
                                'total_payback' => $balonRequest->total_payback,
                                'monthly_installment_amount' => $balonRequest->balon_installment,
                            ],
                        ]
                    ]);
                }

                //Get user uploaded files
                $income_account_print = BalonDocs::where('user_id', $userId)
                    ->where('type', 'income_account_print')
                    ->where('uuid', '!=', '---')
                    ->where('balon_request_id', $balonRequestId)
                    ->select('uuid')
                    ->first();
                $occupation_proof = BalonDocs::where('user_id', $userId)
                    ->where('type', 'occupation_proof')
                    ->where('uuid', '!=', '---')
                    ->where('balon_request_id', $balonRequestId)
                    ->select('uuid')
                    ->first();
                $income_cheque = BalonDocs::where('user_id', $userId)
                    ->where('type', 'income_cheque')
                    ->where('uuid', '!=', '---')
                    ->where('balon_request_id', $balonRequestId)
                    ->select('uuid')
                    ->first();

                if (!$income_account_print || !$income_cheque) {
                    DB::rollBack();
                    return response()->json([
                        'status' => 'error',
                        'message' => 'لطفا تمام مدارک مورد نیاز را آپلود کنید'
                    ], 400);
                }

                //get residence address
                $residence_address = UserAddress::where('id', $user->address)->first();

                $balonData = [
                    "phone_number" => $user->phone,
                    "national_identifier" => $user->national_id,
                    "birth_date" => Jalalian::fromFormat('Y/m/d', $user->brith_date)->toCarbon()->format('Y-m-d'),
                    "amount" => ($balonRequest->requested_credit / 10),
                    "loan_due" => $balonRequest->payback_period,
                    "residency_type" => $balonRequest->residency_type,
                    "home_phone_number" => str_replace('-', '', $balonRequest->home_phone),
                    "income_amount" => $balonRequest->income_amount,
                    "occupation_type" => $balonRequest->occupation_type,
                    "occupation_title" => $balonRequest->occupation_title,
                    "monthly_cost" => $balonRequest->monthly_cost,
                    "monthly_installments" => $balonRequest->monthly_installments,
                    "residence_address" => [
                        "province" => $residence_address->province,
                        "city" => $residence_address->city,
                        "address" => $residence_address->street,
                        "postal_code" => $residence_address->postal_code
                    ],
                    "income_account_print" => $income_account_print->uuid,
                    "income_cheque" => $income_cheque->uuid,
                    "occupation_proof" => $occupation_proof->uuid ?? null
                ];


                $response = $this->baloanService->createRequest($balonData);

                if (!isset($response['uuid'])) {
                    DB::rollBack();
                    return response()->json($response);
                }

                $balonRequest->step = 5;
                $balonRequest->status = 'created';
                $balonRequest->uuid = $response['uuid'];
                $balonRequest->total_payback = $response['plan_detail']['total_payback'];
                $balonRequest->balon_installment = $response['plan_detail']['monthly_installment_amount'];
                $balonRequest->bayand_confirm = 'confirmed';
                $balonRequest->save();

                //send sms to user
                $message = 'بررسی مدارک درخواست وام شما انجام شد و پرونده وام با موفقیت ایجاد شد. برای ادامه فرآیند به پنل کاربری خود دربایند مراجعه کنید.' . "\n" . 'panel.bayand.ir' . "\n\n";
                $message .= 'بایند';
                $this->sendSMS($user->phone, $message);
                $smsLog = new SmsLogs();
                $smsLog->balon_request_id = $balonRequest->id;
                $smsLog->text = $message;
                $smsLog->save();
                DB::commit();

                return response()->json([
                    'status' => 'success',
                    'message' => 'پرونده وام با موفقیت ایجاد شد.',
                    'data' => $response
                ]);
            } finally {
                optional($lock)->release();
            }
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'خطا در ثبت اطلاعات: ' . $e->getMessage()
            ], 500);
        }

    }

    public function bayandUpdateLoan(Request $request)
    {

        $balonRequest = Balon::where('user_id', Auth::id())->latest()->first();

        if (!$balonRequest) {
            return response()->json([
                'status' => 'error',
                'message' => 'درخواست وام یافت نشد'
            ], 404);
        }


        $balonRequest->bayand_confirm = 'waiting';
        $balonRequest->save();

        // تبدیل need_correction به آرایه
        $needCorrectionArray = [];
        if (!empty($balonRequest->need_correction)) {
            if (is_string($balonRequest->need_correction) && (
                    (substr($balonRequest->need_correction, 0, 1) === '[' && substr($balonRequest->need_correction, -1) === ']') ||
                    (substr($balonRequest->need_correction, 0, 1) === '{' && substr($balonRequest->need_correction, -1) === '}')
                )) {
                $decoded = json_decode($balonRequest->need_correction, true);
                if (is_array($decoded)) {
                    $needCorrectionArray = $decoded;
                }
            } else {
                $needCorrectionArray = array_map('trim', explode(',', $balonRequest->need_correction));
            }
        }


        // داده‌های جدید را فقط برای فیلدهای مورد نیاز جمع‌آوری کن
        $updateData = [];
        $residenceAddressData = [];

        foreach ($needCorrectionArray as $field) {
            // Handle residence_address fields
            if (strpos($field, 'residence_address.') === 0) {
                $addressField = str_replace('residence_address.', '', $field);
                if ($request->has($addressField)) {
                    $residenceAddressData[$addressField] = $request->input($addressField);
                }
            } else {
                // Handle other fields
                if ($request->has($field)) {
                    $updateData[$field] = $request->input($field);
                }
            }
        }

        // Add residence_address to updateData if there are address fields to update
        if (!empty($residenceAddressData)) {
            $updateData['residence_address'] = $residenceAddressData;
        }


        // ویرایش داده‌ها در دیتابیس
        try {
            // به‌روزرسانی فیلدهای اصلی
            foreach ($updateData as $field => $value) {
                if ($field !== 'residence_address') {
                    $balonRequest->$field = $value;
                }
            }

            // به‌روزرسانی آدرس محل سکونت
            if (isset($updateData['residence_address'])) {
                $currentResidenceAddress = $balonRequest->residence_address ? json_decode($balonRequest->residence_address, true) : [];
                $updatedResidenceAddress = array_merge($currentResidenceAddress, $updateData['residence_address']);
                $balonRequest->residence_address = json_encode($updatedResidenceAddress);
            }

            // ذخیره تغییرات در دیتابیس
            $balonRequest->save();

            return response()->json([
                'status' => 'success',
                'message' => 'درخواست اصلاح با موفقیت انجام شد.',
                'data' => $balonRequest->fresh()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطا در ویرایش داده‌ها: ' . $e->getMessage()
            ], 500);
        }

    }

    public function adminUpdateLoan(Request $request)
    {
        $validatedData = $request->validate([
            'user_id' => 'required|integer',
        ]);

        $userId = $validatedData['user_id'];

        // دریافت درخواست وام بر اساس user_id دریافتی
        $balonRequest = Balon::where('user_id', $userId)->latest()->first();

        if (!$balonRequest) {
            return response()->json([
                'status' => 'error',
                'message' => 'درخواست وام یافت نشد'
            ], 404);
        }

        $needCorrectionArray = [];
        if (!empty($balonRequest->need_correction)) {
            if (is_string($balonRequest->need_correction) && (
                    (substr($balonRequest->need_correction, 0, 1) === '[' && substr($balonRequest->need_correction, -1) === ']') ||
                    (substr($balonRequest->need_correction, 0, 1) === '{' && substr($balonRequest->need_correction, -1) === '}')
                )) {
                $decoded = json_decode($balonRequest->need_correction, true);
                if (is_array($decoded)) {
                    $needCorrectionArray = $decoded;
                }
            } else {
                $needCorrectionArray = array_map('trim', explode(',', $balonRequest->need_correction));
            }
        }


// داده‌های جدید را فقط برای فیلدهای مورد نیاز از دیتابیس جمع‌آوری کن
        $updateData = [];
        $residenceAddressData = [];

        foreach ($needCorrectionArray as $field) {
            // Handle residence_address fields
            if (strpos($field, 'residence_address.') === 0) {
                // دریافت آدرس کاربر از دیتابیس
                $residenceAddress = UserAddress::where('id', Auth::user()->address)->first();
                $addressField = str_replace('residence_address.', '', $field);
                if ($residenceAddress && isset($residenceAddress->$addressField)) {
                    $residenceAddressData[$addressField] = $residenceAddress->$addressField;
                }
            } else {
                // Handle other fields
                if (isset($balonRequest->$field)) {
                    $updateData[$field] = $balonRequest->$field;
                } else {
                    // Handle special cases
                    if ($field === 'amount') {
                        $updateData[$field] = ($balonRequest->requested_credit / 10); // Convert to Toman
                    } else if ($field === 'loan_due') {
                        $updateData[$field] = $balonRequest->payback_period;
                    } else if ($field === 'occupation_type') {
                        $updateData[$field] = $balonRequest->occupation_type;
                    } else if ($field === 'income_account_print' || $field === 'income_cheque' || $field === 'occupation_proof') {
                        $doc = BalonDocs::where('type', $field)->where('user_id', $userId)->latest()->first();
                        if ($doc) {
                            $updateData[$field] = $doc->uuid;
                        }
                    }
                }
            }
        }

// Add residence_address to updateData if there are address fields to update
        if (!empty($residenceAddressData)) {
            $updateData['residence_address'] = $residenceAddressData;
        }

        // ارسال داده‌ها به سرویس
        $response = $this->baloanService->updateLoan($balonRequest->uuid, $updateData);

        // اگر response 200 باشد
        if (!isset($response['uuid'])) {
            return response()->json([
                'status' => 'error',
                'message' => $response['message'],
            ], 500);
        }

        $balonRequest->status = 'loan_updated';
        $balonRequest->step = 5;
        $balonRequest->total_payback = $response['plan_detail']['total_payback'];
        $balonRequest->balon_installment = $response['plan_detail']['monthly_installment_amount'];
        $balonRequest->save();

        return response()->json([
            'status' => 'success',
            'message' => 'درخواست اصلاح با موفقیت ارسال شد.',
            'response' => $response
        ]);

    }

}

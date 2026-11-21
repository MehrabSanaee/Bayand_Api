<?php

namespace Modules\CPG\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Modules\CPG\App\Models\BayandFactors;
use Modules\Loan\App\Models\CreditTransactions;
use Modules\Loan\App\Models\Loan;
use Modules\Loan\App\Models\UserCredit;
use Modules\Loan\App\Models\UserLoan;
use Modules\Vendors\App\Models\Vendors;
use Modules\Vendors\App\Models\VendorsLoan;
use Morilog\Jalali\Jalalian;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Panel\App\Traits\CurlTrait;
use Modules\CPG\App\Models\FactorsOtp as ModelsFactorsOtp;

use function Laravel\Prompts\select;

class CPGController extends Controller
{
    use CurlTrait;
    public function userFactors()
    {
        try {
            $user = Auth::user();
            
            // Check if BayandFactors table exists
            if (!Schema::hasTable('bayand_factors')) {
                return \response()->json([
                    'factors' => [],
                    'credit' => [],
                    'vendorsLoan' => [],
                    'message' => 'جدول فاکتورها موجود نیست'
                ]);
            }
            
            // Get factors without vendor relationship first to check if any exist
            $factors = BayandFactors::where('user_id' , $user->id)->get();
            
            // If no factors found, return empty arrays
            if ($factors->isEmpty()) {
                return \response()->json([
                    'factors' => [],
                    'credit' => [],
                    'vendorsLoan' => [],
                    'message' => 'فاکتوری برای این کاربر یافت نشد'
                ]);
            }
            
            // Load vendor relationship
            $factors = BayandFactors::where('user_id' , $user->id)->with('vendor:id,name')->orderBy('created_at', 'desc')->where('deleted' , '0')->get();
            
            $credit = UserCredit::select('id' , 'user_loan_id' , 'vendor_id' , 'credit_amount' , 'credit_received')->where('user_id' , $user->id)->with('userLoan')->get();
            foreach ($credit as $item) {
                if ($item->userLoan) {
                    $loan = Loan::where('id' , $item->userLoan->loan_id)->select('name')->first();
                    $item->loan_name = $loan ? $loan->name : '';
                    $item->loan_id = $item->userLoan->loan_id;
                }
                
                // اضافه کردن نام vendor
                $vendor = Vendors::where('id', $item->vendor_id)->select('name')->first();
                $item->vendor_name = $vendor ? $vendor->name : '';
            }
            
            return \response()->json([
                'factors' => $factors,
                'credit' => $credit,
                'vendorsLoan' => VendorsLoan::all(),
            ]);
        } catch (\Exception $e) {
            Log::error('Error in userFactors: ' . $e->getMessage());
            return \response()->json([
                'factors' => [],
                'credit' => [],
                'vendorsLoan' => [],
                'error' => 'خطا در دریافت اطلاعات: ' . $e->getMessage()
            ], 500);
        }
    }

    public function payFactor(Request $request){
        $user = Auth::user();

        $factor_ids = $request->get('factor_ids');
        $credit = UserCredit::where('id' , $request->get('credit_id'))->first();

        foreach ($factor_ids as $factor_id){
            $factor = BayandFactors::find($factor_id);
            $factor->pay_status = 'paid';
            $factor->pay_time = Carbon::now();
            $factor->save();

            $credit->credit_amount = $credit->credit_amount - $factor->factor_amount;
            $credit->save();

            $transaction = new CreditTransactions();
            $transaction->credit_id = $credit->id;
            $transaction->amount = $factor->factor_amount;
            $transaction->type = 1;
            $transaction->pay_for = 'پرداخت فاکتور به ازای خرید از فروشگاه '.$factor->vendor->name;
            $transaction->save();

        }
        return \response()->json('success'
        );

    }

    public function sendPaymentOtp(Request $request)
    {
        try {
            $user = Auth::user();
            
            // Validate request
            $request->validate([
                'factor_ids' => 'required|array',
                'credit_id' => 'required|integer',
                'vendor_id' => 'required|integer'
            ]);

            // Check if credit exists and belongs to user
            $credit = UserCredit::where('id', $request->credit_id)
                ->where('user_id', $user->id)
                ->first();

            if (!$credit) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'اعتبار مورد نظر یافت نشد'
                ], 404);
            }

            // Check if factors exist and belong to user
            $factors = BayandFactors::whereIn('id', $request->factor_ids)
                ->where('user_id', $user->id)
                ->get();

            if ($factors->count() !== count($request->factor_ids)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'فاکتورهای انتخاب شده یافت نشد'
                ], 404);
            }

            // Calculate total amount
            $totalAmount = $factors->sum('factor_amount');

            // Check if credit is sufficient
            if ($credit->credit_amount < $totalAmount) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'اعتبار شما برای پرداخت این فاکتورها کافی نیست'
                ], 400);
            }

            // Generate OTP code
            $otpCode = mt_rand(10000, 99999);
            
            // Store OTP in cache with user-specific key
            $cacheKey = "payment_otp_{$user->id}_{$request->credit_id}";
            Cache::put($cacheKey, $otpCode, now()->addMinutes(2));

            // Store payment data in cache for verification
            $paymentData = [
                'factor_ids' => $request->factor_ids,
                'credit_id' => $request->credit_id,
                'vendor_id' => $request->vendor_id,
                'total_amount' => $totalAmount,
                'user_id' => $user->id
            ];
            Cache::put("payment_data_{$user->id}_{$request->credit_id}", $paymentData, now()->addMinutes(2));

            // Send OTP via SMS
            $this->sendPaymentOtpSms($user->phone, $otpCode);

            return response()->json([
                'status' => 'success',
                'message' => 'کد تایید ارسال شد'
            ]);

        } catch (\Exception $e) {
            Log::error('Error in sendPaymentOtp: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'خطا در ارسال کد تایید: ' . $e->getMessage()
            ], 500);
        }
    }

    public function verifyPaymentOtp(Request $request)
    {
        try {
            $user = Auth::user();
            
            // Validate request
            $request->validate([
                'factor_ids' => 'required|array',
                'credit_id' => 'required|integer',
                'vendor_id' => 'required|integer',
                'otp_code' => 'required|string|size:5'
            ]);

            // Get cached OTP
            $cacheKey = "payment_otp_{$user->id}_{$request->credit_id}";
            $cachedOtp = Cache::get($cacheKey);

            if (!$cachedOtp) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'کد تایید منقضی شده است. لطفا دوباره درخواست کنید'
                ], 400);
            }

            // Verify OTP
            if ($cachedOtp != (int)$request->otp_code) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'کد تایید وارد شده صحیح نمی باشد'
                ], 400);
            }

            

            // Get payment data from cache
            $paymentDataKey = "payment_data_{$user->id}_{$request->credit_id}";
            $paymentData = Cache::get($paymentDataKey);

            if (!$paymentData) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'اطلاعات پرداخت یافت نشد. لطفا دوباره تلاش کنید'
                ], 400);
            }

            // Verify payment data matches
            if ($paymentData['factor_ids'] != $request->factor_ids ||
                $paymentData['credit_id'] != $request->credit_id ||
                $paymentData['vendor_id'] != $request->vendor_id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'اطلاعات پرداخت تغییر کرده است. لطفا دوباره تلاش کنید'
                ], 400);
            }

            // Get credit
            $credit = UserCredit::where('id', $request->credit_id)
                ->where('user_id', $user->id)
                ->first();

            if (!$credit) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'اعتبار مورد نظر یافت نشد'
                ], 404);
            }

            // Get factors with vendor relationship
            $factors = BayandFactors::whereIn('id', $request->factor_ids)
                ->where('user_id', $user->id)
                ->with('vendor:id,name')
                ->get();

            if ($factors->count() !== count($request->factor_ids)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'فاکتورهای انتخاب شده یافت نشد'
                ], 404);
            }

            // Calculate total amount
            $totalAmount = $factors->sum('factor_amount');

            // Check if credit is still sufficient
            if ($credit->credit_amount < $totalAmount) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'اعتبار شما برای پرداخت این فاکتورها کافی نیست'
                ], 400);
            }

            // Process payment
            foreach ($factors as $factor) {
                $factor->pay_status = 'paid';
                $factor->pay_time = Carbon::now();
                $factor->save();

                // Deduct from credit
                $credit->credit_amount = $credit->credit_amount - $factor->factor_amount;
                $credit->save();

                // Create transaction record
                $transaction = new CreditTransactions();
                $transaction->credit_id = $credit->id;
                $transaction->amount = $factor->factor_amount;
                $transaction->type = 1;
                $transaction->pay_for = 'پرداخت فاکتور به ازای خرید از فروشگاه';
                $transaction->save();

                //Save factors otp log 
                $otpLog = new ModelsFactorsOtp();
                $otpLog->bayand_factor_id = $factor->id;
                $otpLog->user_id = $user->id;
                $otpLog->otp = (int)$request->otp_code;
                $otpLog->save();

            }

            // Clear cache
            Cache::forget($cacheKey);
            Cache::forget($paymentDataKey);

            return response()->json([
                'status' => 'success',
                'message' => 'پرداخت با موفقیت انجام شد'
            ]);

        } catch (\Exception $e) {
            Log::error('Error in verifyPaymentOtp: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'status' => 'error',
                'message' => 'خطا در تایید پرداخت: ' . $e->getMessage()
            ], 500);
        }
    }

    private function sendPaymentOtpSms($phone, $code)
    {
        try {
            $url = "http://api.kavenegar.com/v1/7944427A7639636C4C3462414C4642726E6A374566454B4969656162545A766861596F376F744D577550733D/sms/send.json";

        $data = [
            'receptor' => $phone,
            'message' => 'کد تایید پرداخت فاکتور شما: '.$code,
        ];


            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));

            $response = curl_exec($ch);

            if (curl_errno($ch)) {
                Log::error('SMS sending error: ' . curl_error($ch));
                return false;
            }

            curl_close($ch);

            $result = json_decode($response);
            
            if ($result && isset($result->return) && $result->return->status === 200) {
                return true;
            } else {
                Log::error('SMS sending failed: ' . $response);
                return false;
            }

        } catch (\Exception $e) {
            Log::error('Error sending payment OTP SMS: ' . $e->getMessage());
            return false;
        }
    }

    public function verifyPaymentOtpSimple(Request $request)
    {
        try {
            $user = Auth::user();
            
            // Basic validation
            $request->validate([
                'factor_ids' => 'required|array',
                'credit_id' => 'required|integer',
                'vendor_id' => 'required|integer',
                'otp_code' => 'required|string|size:5'
            ]);

            // Get cached OTP
            $cacheKey = "payment_otp_{$user->id}_{$request->credit_id}";
            $cachedOtp = Cache::get($cacheKey);

            if (!$cachedOtp) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'کد تایید منقضی شده است'
                ], 400);
            }

            // Verify OTP
            if ($cachedOtp != (int)$request->otp_code) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'کد تایید وارد شده صحیح نمی باشد'
                ], 400);
            }

            // Simple success response for testing
            return response()->json([
                'status' => 'success',
                'message' => 'OTP verified successfully (test mode)'
            ]);

        } catch (\Exception $e) {
            Log::error('Error in verifyPaymentOtpSimple: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'status' => 'error',
                'message' => 'خطا در تایید پرداخت: ' . $e->getMessage()
            ], 500);
        }
    }

    public function testOtp()
    {
        try {
            $user = Auth::user();
            
            // Test basic functionality
            $testData = [
                'user_id' => $user->id,
                'credit_exists' => UserCredit::where('user_id', $user->id)->exists(),
                'factors_exist' => BayandFactors::where('user_id', $user->id)->exists(),
                'cache_working' => Cache::put('test_key', 'test_value', 60),
                'cache_retrieve' => Cache::get('test_key')
            ];
            
            return response()->json([
                'status' => 'success',
                'test_data' => $testData
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ], 500);
        }
    }

    public function overdueInstallment() {
        $userId = auth()->id();
        $userInstallments = UserLoan::with(['installments' , 'loan' => function($query) {
            $query->select('id', 'name');
        }])->where(['user_id' => $userId ,'status' => 0])->select('id' , 'user_id' , 'loan_id')->get();

        $hasOverdue = false;

        $userInstallments->each(function ($userLoan) use (&$hasOverdue) {

            $userLoan->installments->map(function ($installment) use (&$hasOverdue) {
                if ($installment->status == 0) {
                    $installment->overdue = Jalalian::fromFormat('Y-m-d', $installment->due_date)->toCarbon()->isPast();
                    
                    if ($installment->overdue) {
                        $hasOverdue = true;
                    }
                }

                return $installment;
            });
        });

        return $hasOverdue;
    }
}

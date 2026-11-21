<?php

namespace Modules\Panel\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Modules\Panel\App\Http\Requests\CodeRequest;
use Modules\Panel\App\Http\Requests\PhoneRequest;
use Modules\Panel\App\Http\Requests\RegisterRequest;
use Modules\Panel\App\Models\Role;
use Modules\Panel\App\Models\User;
use Modules\Panel\App\Models\UserApi;
use Modules\Panel\App\Models\UserLoginLog;
use Melipayamak\MelipayamakApi;
use Modules\Panel\App\Models\PhoneLog;
use Modules\Panel\App\Traits\CurlTrait;
use Modules\Panel\App\Models\LastOtp;
class AuthController extends Controller
{
    use CurlTrait;

    //@ Handle sending the verification code to the user's phone
    public function sendVerificationCode(PhoneRequest $request)
    {
        
        $phone = $request->input('phone');
        $user = User::where('phone' , $phone)->first();

        //? Check failed attempts num
        if ($user){
            $failedLoginStatus = $this->checkFailedAttempts($user);
            if ($failedLoginStatus['status'] === 'failed'){
                return response()->json([
                    'error' => "تلاش های درخواست کد شما بیش از حد مجاز می باشد. لطفا {$failedLoginStatus['remainingTime']} دقیقه دیگر تلاش نمایید."
                ]);
            }
        }

        //? Create a random code, save in server cache
        $code = mt_rand(10000, 99999);
        Cache::put("OTP_Code_{$phone}" , $code , now()->addMinutes(2));

        // Store the OTP code in LastOtp table
        $lastOtp = LastOtp::where('phone', $phone)->first();
        if ($lastOtp) {
            // Update existing record
            $lastOtp->last_otp = $code;
            $lastOtp->save();
        } else {
            // Create new record
           LastOtp::create([
                'phone' => $phone,
                'last_otp' => $code
            ]);
        }

        //? Send SMS
        //? Use send smsOTP trait
        $res = $this->sendOTP($phone, $code);
        if ( $res->return->status === 200 ){
            return response()->json([
                'status' => 'success',
            ] , 200);
        } else {
            return response()->json([
                'error' => 'ارسال پیامک با مشکل مواجه شد. لطفا دوباره تلاش کنید. | کد خطا: ' . $res->return->status
            ]);
        }

    }

    //@ Verify the code entered by the user
    public function verifyCode(CodeRequest $request)
    {
        $phone = $request->input('phone');
        $code = Cache::get("OTP_Code_{$phone}");
        $user = User::where('phone' , $phone)->first();
        //? Create a new user if it doesn't exist
        if (!$user){
//            $user = User::create(['phone' => $phone]);

            if ($code && $code === (int)$request->input('code')) {
                return response()->json(['status' => 'register']);
            }
        } else {
            //? Check failed attempts num
            $failedLoginStatus = $this->checkFailedAttempts($user);
            if ($failedLoginStatus['status'] === 'failed'){
                return response()->json([
                    'error' => "تلاش های ورود ناموفق شما بیش از حد مجاز می باشد. لطفا {$failedLoginStatus['remainingTime']} دقیقه دیگر تلاش نمایید."
                ]);
            }
            $status = 'login';
        }

        //? Compare user code with server cache code
        if ($code && $code === (int)$request->input('code')) {
            Cache::forget("OTP_Code_{$phone}");
            $token = auth()->login($user);

            //? Save login login log to DB
            $this->saveLoginLog($user->id , 'success' , null , 0 , $request->ip() , $request->header('User-Agent'));
            return response()->json(['status' => $status , 'user' => $user , 'token' => $token]);
        } else {
            //? Get last failed login log
            $failed_attempts = $user->userLoginLog()
                ->latest('created_at')
                ->where(['status' => 'failed'])
                ->first(['failed_attempts' , 'created_at']);


            //? Save new failed login record in DB
            if(!$failed_attempts){
                $this->saveLoginLog($user->id , 'failed' , 'OTP Invalid' , 1 , $request->ip() , $request->header('User-Agent'));
                $failed_attempts['failed_attempts'] = 1;
            } else {
                $this->saveLoginLog($user->id , 'failed' , 'OTP Invalid' , $failed_attempts['failed_attempts'] + 1 , $request->ip() , $request->header('User-Agent'));
                $failed_attempts['failed_attempts'] = $failed_attempts['failed_attempts'] + 1;
            }
            return response()->json([
                'error' => "کد وارد شده صحیح نمی باشد. تعداد ورود های ناموفق {$failed_attempts['failed_attempts']} از 5"
            ]);
        }
    }

    //@  Handle user registration form
    public function registerForm(RegisterRequest $request)
    {
        //? Check for national code exist
        $oderNationalCode = User::where('national_id', $request->input('melicode'))->first();
        if ($oderNationalCode && $oderNationalCode->phone !== $request->phone) {
            return \response()->json([
                'error' => 'این کدملی قبلا با شماره تماس دیگری ثبت نام نموده است. لطفا از آن شماره جهت ورود استفاده نمایید.'
            ]);
        }

        //? Check for matched phone & ncode
        $isMatched = $this->shahkarMatch($request->phone, $request->input('melicode'));
        if ($isMatched->responseContext->status->code === 0 && $isMatched->isMatched === false) {
            return \response()->json([
                'error' => 'کد ملی و شماره تماس وارد شده می بایست متعلق به یک کد ملی باشد.'
            ]);
        } elseif ($isMatched->responseContext->status->code !== 0) {
            return \response()->json([
                'error' => 'مشکلی در دریافت اطلاعات شما پیش آمده لطفا مجددا تلاش فرمایید.'
            ]);
        }
        //? Get name match api data
        $nameMatch = $this->nameMatch($request->input('brith'), $request->input('melicode'));
        if ($nameMatch->responseContext->status->code !== 0) {
            return \response()->json([
                'errorBrith' => 'تاریخ تولد و کد ملی وارد شده با یکدیگر مطابفت ندارد. لطفا مجددا تلاش فرمایید'
            ]);
        }


        //? Save user data in DB
        $user = new User();
        $user->fname = $request->input('fname');
        $user->lname = $request->input('lname');
        $user->national_id = $request->input('melicode');
        $user->brith_date = $request->input('brith');
        $user->phone = $request->input('phone');
        $user->save();

        if ($nameMatch->responseContext->status->code == 0) {
            //? save data in user api table

            $userApi = UserApi::create([
                'user_id' => $user->id,
                'firstName' => $nameMatch->basicInformation->firstName,
                'lastName' => $nameMatch->basicInformation->lastName,
                'fatherName' => $nameMatch->basicInformation->fatherName,
                'gender' => $nameMatch->basicInformation->gender,
                'shenasnameSeri' => $nameMatch->identificationInformation->shenasnameSeri,
                'shenasnameSerial' =>$nameMatch->identificationInformation->shenasnameSerial,
                'shenasnamehNumber' =>$nameMatch->identificationInformation->shenasnamehNumber,
                'deathStatus' =>$nameMatch->registrationStatus->deathStatus,
            ]);

            $user->api_sync = 1;
            $user->fname = $nameMatch->basicInformation->firstName;
            $user->lname = $nameMatch->basicInformation->lastName;
            $user->dad_name = $nameMatch->basicInformation->fatherName;
            $user->save();
        }



        //? Find the 'user' role
        $userRole = Role::where('name', 'user')->first();

        //? Attach the 'user' role to the newly created user
        if ($userRole) {
            $user->roles()->attach($userRole->id);
        }
        $token = auth()->login($user);

        $message = 'به بایند خوش آمدید. ثبت نام شما با موفقیت انجام شد';
        $res = $this->sendSMS($user->phone, $message);

        return response()->json([
            'status' => 'success',
            'user' => $user,
            'token' => $token
        ]);
    }

    //@  Log login attempts
    public function saveLoginLog($userId, $status , $error = null , $failedAttempts = 0 , $ip , $userAgent)
    {
        UserLoginLog::create([
            'user_id' => $userId,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'status' => $status,  // 'success' or 'failed'
            'error' => $error,
            'failed_attempts' => $failedAttempts,
        ]);
    }

    //@ Initialize authenticated user data
    public function init()
    {
        $user = auth()->user();
        return response()->json([
            'data' => $user
        ]);
    }

    //@ Check for failed login attempts and block accordingly
    public function checkFailedAttempts($user)
    {
        $return['status'] = 'success';
        $return['remainingTime'] = 0;
        //? Get latest failed login
        $loginLog = $user->userLoginLog()
            ->latest('created_at')
            ->where(['status' => 'failed'])
            ->first(['failed_attempts' , 'created_at']);

        if ($loginLog){
            //? Time since last failed login
            $validTime = abs(Carbon::now()->diffInMinutes($loginLog->created_at));

            //? Allowed wrong code test = 5
            //? Check number of failed logins
            if ($loginLog->failed_attempts >= env('WRONG_LOGIN_ALLOWED')){
                //? Block time for more than 5 failed login = 30 Min
                if ($validTime < env('BLOCK_TIME')){
                    $return['remainingTime'] = intval(env('BLOCK_TIME') - $validTime);
                    $return['status'] = 'failed';
                } else {
                    $user->userLoginLog()
                        ->latest('created_at')
                        ->where('status' , 'failed')->update([
                            'failed_attempts' => 0
                        ]);
                }
            }
        }

        return $return;
    }
    public function loginAsUser(Request $request)
    {
        $userId = $request->userId;
        $user = User::where('id' , $userId)->first();
        $token = auth()->login($user);
        return response()->json([
            'status' => 'success',
            'user' => $user,
            'token' => $token
        ]);
//        return auth()->user();
    }

    public function changePhoneOtpSend(Request $request){
        $phone = $request->input('phone');
        $user = User::where('phone' , $request->input('prev_phone'))->first();

        $shahkar = $this->shahkarMatch($phone , $user->national_id);
        if($shahkar->isMatched === true){
            //? Create a random code, save in server cache
            $code = mt_rand(10000, 99999);
            Cache::put("OTP_Code_{$phone}" , $code , now()->addMinutes(2));

            //? Send SMS
            //? Use send smsOTP trait
            $res = $this->sendOTP($phone, $code);
            if ( $res->return->status === 200 ){
                return response()->json([
                    'status' => 'success',
                ] , 200);
            } else {
                return response()->json([
                    'error' => 'ارسال پیامک با مشکل مواجه شد. لطفا دوباره تلاش کنید. | کد خطا: ' . $res->return->status
                ]);
            }
        } else {
            return response()->json([
                'error' => 'کدملی و شماره موبایل وارد شده مطابقت ندارد'
            ]);
        }
     

    }
    
    public function changePhone(Request $request)
    {
        $new_phone = $request->input('phone');
        $code = Cache::get("OTP_Code_{$new_phone}");
        $prev_phone = $request->input('prev_phone');
        $user = User::where('phone' , $prev_phone)->first();


        //? Compare user code with server cache code
        if ($code && $code === (int)$request->input('code')) {
            Cache::forget("OTP_Code_{$new_phone}");
            $phoneLog = new PhoneLog();
            $phoneLog->user_id = $user->id;
            $phoneLog->new_phone = $new_phone;
            $phoneLog->old_phone = $prev_phone;
            $phoneLog->save();

            $user->phone = $new_phone;
            $user->save();
            return response()->json(['status' => 'success']);
        } else {

            return response()->json([
                'error' => "کد وارد شده صحیح نمی باشد."
            ]);
        }
    }

}

<?php

namespace Modules\Balon\App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Modules\Balon\App\Models\Balon;
use Modules\Loan\App\Models\UserCredit;
use Modules\Panel\App\Traits\CurlTrait;
use Modules\Panel\App\Models\User;
use Modules\Balon\App\Models\BalonReasonLogs as ModelsBalonReasonLogs;
use Modules\Balon\App\Models\SmsLogs;

class BalonServices
{
    use CurlTrait;
    protected $baseUrl;
    protected $username;
    protected $password;
    protected $accessToken;
    protected $refreshToken;
    protected $tokenExpiresAt;

    public function __construct() {
        $this->baseUrl = rtrim(config('balon.api_url'), '/');
        $this->username = config('balon.username');
        $this->password = config('balon.password');
        $this->loadTokensFromCache();
    }

    protected function loadTokensFromCache()
    {
        $this->accessToken = Cache::get('balon_access_token');
        $this->refreshToken = Cache::get('balon_refresh_token');
        $this->tokenExpiresAt = Cache::get('balon_token_expires_at');
    }

    protected function saveTokensToCache($response)
    {
        $this->accessToken = $response['access'];
        $this->refreshToken = $response['refresh'];
        $this->tokenExpiresAt = now()->addSeconds($response['expires_in'] ?? 3600);

        Cache::put('balon_access_token', $this->accessToken, $this->tokenExpiresAt);
        Cache::put('balon_refresh_token', $this->refreshToken, $this->tokenExpiresAt);
        Cache::put('balon_token_expires_at', $this->tokenExpiresAt, $this->tokenExpiresAt);
    }

    public function authenticate()
    {
        try {
            $response = Http::post($this->baseUrl . '/token/', [
                'username' => $this->username,
                'password' => $this->password
            ]);

            if ($response->successful()) {
                $this->saveTokensToCache($response->json());
                return true;
            }

            Log::error('Baloan authentication failed', [
                'status' => $response->status(),
                'response' => $response->json()
            ]);

            return false;
        } catch (\Exception $e) {
            Log::error('Baloan authentication error', ['error' => $e->getMessage()]);
            return false;
        }
    }

    protected function refreshToken()
    {
        if (!$this->refreshToken) {
            return $this->authenticate();
        }

        try {
            $response = Http::post($this->baseUrl . '/token/refresh/', [
                'refresh' => $this->refreshToken
            ]);

            if ($response->successful()) {
                $this->saveTokensToCache($response->json());
                return true;
            }

            // If refresh token is invalid, try to authenticate again
            return $this->authenticate();
        } catch (\Exception $e) {
            Log::error('Baloan token refresh error', ['error' => $e->getMessage()]);
            return $this->authenticate();
        }
    }

    protected function ensureValidToken()
    {
        if (!$this->accessToken || !$this->tokenExpiresAt || $this->tokenExpiresAt->isPast()) {
            if (!$this->refreshToken) {
                return $this->authenticate();
            }
            return $this->refreshToken();
        }
        return true;
    }

    public function getLoanPolicies()
    {

        if (!$this->ensureValidToken()) {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Accept-Language' => 'en',
                'Authorization' => 'Bearer ' . $this->accessToken
            ])->get($this->baseUrl . '/loan-policies/');



            if ($response->successful()) {
                return $response->json();
            }

            // If token is invalid, try to refresh and retry once
            if ($response->status() === 401) {
                if ($this->refreshToken()) {
                    $response = Http::withHeaders([
                        'Accept-Language' => 'en',
                        'Authorization' => 'Bearer ' . $this->accessToken
                    ])->get($this->baseUrl . '/loan-policies/');

                    if ($response->successful()) {
                        return $response->json();
                    }
                }
            }

            Log::error('Failed to get loan policies', [
                'status' => $response->status(),
                'response' => $response->json()
            ]);
            return null;
        } catch (\Exception $e) {
            Log::error('Error getting loan policies', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Check a requested amount (Rial) and loan due (months) against the bank loan policies.
     * Policy amounts are in million Toman. Returns null when valid, otherwise an error message.
     */
    public function validateAgainstPolicies($amountRial, $loanDue)
    {
        $policies = $this->getLoanPolicies();
        if (!is_array($policies)) {
            return 'امکان دریافت سقف وام از سرویس بانک وجود ندارد. لطفا دقایقی دیگر مجددا تلاش کنید.';
        }

        $amount = ((float) $amountRial) / 10000000; // Rial -> million Toman
        $amountMatched = false;
        foreach ($policies as $policy) {
            if (!is_array($policy) || !isset($policy['amount']['lower'], $policy['amount']['upper'])) {
                continue;
            }
            $lower = (float) $policy['amount']['lower'];
            $upper = (float) $policy['amount']['upper'];
            $bounds = $policy['amount']['bounds'] ?? '[)';
            $aboveLower = str_starts_with($bounds, '(') ? $amount > $lower : $amount >= $lower;
            $belowUpper = str_ends_with($bounds, ']') ? $amount <= $upper : $amount < $upper;
            if (!$aboveLower || !$belowUpper) {
                continue;
            }
            $amountMatched = true;
            if (in_array((int) $loanDue, array_map('intval', $policy['possible_loan_dues'] ?? []), true)) {
                return null;
            }
        }

        return $amountMatched
            ? 'مدت بازپرداخت انتخابی برای این مبلغ مجاز نیست.'
            : 'مبلغ درخواستی خارج از سقف و کف مجاز وام است.';
    }

    public function uploadFile($file)
    {
        if (!$this->ensureValidToken()) {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Accept-Language' => 'en',
                'Authorization' => 'Bearer ' . $this->accessToken
            ])->attach(
                'file',
                file_get_contents($file->getRealPath()),
                $file->getClientOriginalName(),
                ['Content-Type' => $file->getMimeType()]
            )->post('https://api.baloan.ir/api/v1/utility/file-upload/');

            if ($response->successful()) {
                return $response->json()['data'];
            }

            // If token is invalid, try to refresh and retry once
            if ($response->status() === 401) {
                if ($this->refreshToken()) {
                    $response = Http::withHeaders([
                        'Accept-Language' => 'en',
                        'Authorization' => 'Bearer ' . $this->accessToken
                    ])->attach(
                        'file',
                        file_get_contents($file->getRealPath()),
                        $file->getClientOriginalName(),
                        ['Content-Type' => $file->getMimeType()]
                    )->post($this->baseUrl . '/api/v1/utility/file-upload/');

                    if ($response->successful()) {
                        return $response->json()['data'];
                    }
                }
            }

            Log::error('Failed to upload file', [
                'status' => $response->status(),
                'response' => $response->json()
            ]);
            return null;
        } catch (\Exception $e) {
            Log::error('Error uploading file', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function createRequest($data)
    {
        if (!$this->ensureValidToken()) {
            Log::error('create loan token error');
            return null;
        }
        try {
            Log::info('create loan with this data:', [
                'data' => $data,
            ]);
            $response = Http::withHeaders([
                'Accept-Language' => 'en',
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json'
            ])->post($this->baseUrl . '/loan/', $data);


            Log::error('create loan', [
                'status' => $response->status(),
                'response' => $response->json(),
                'data' => $data
            ]);
            if ($response->successful()) {
                Log::info('create loan', [
                    'status' => $response->status(),
                    'response' => $response->json()
                ]);
                return $response->json();
            }

            // If token is invalid, try to refresh and retry once
            if ($response->status() === 401) {
                if ($this->refreshToken()) {
                    $response = Http::withHeaders([
                        'Accept-Language' => 'en',
                        'Authorization' => 'Bearer ' . $this->accessToken,
                        'Content-Type' => 'application/json'
                    ])->post($this->baseUrl . '/loan/', $data);

                    Log::error('create loan', [
                        'status' => $response->status(),
                        'response' => $response->json()
                    ]);
                    if ($response->successful()) {
                        return $response->json();
                    }
                }
            }

            Log::error('Error creating loan request', [

                'response' => $response
            ]);
            return $response->json();
        } catch (\Exception $e) {
            Log::error('Error creating loan request', [
                'error' => $e->getMessage(),
                'request_data' => $data
            ]);
            return null;
        }
    }

    public function updateLoan($uuid, $data){
        if (!$this->ensureValidToken()) {
            return null;
        }
        try {

            $response = Http::withHeaders([
                'Accept-Language' => 'en',
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json'
            ])->patch($this->baseUrl . '/loan/' . $uuid . '/', $data);

            if ($response->successful()) {
                return $response->json();
            }

            // If token is invalid, try to refresh and retry once
            if ($response->status() === 401) {
                if ($this->refreshToken()) {
                    $response = Http::timeout(60)->withHeaders([
                        'Accept-Language' => 'en',
                        'Authorization' => 'Bearer ' . $this->accessToken,
                        'Content-Type' => 'application/json'
                    ])->patch($this->baseUrl . '/loan/' . $uuid . '/', $data);

                    if ($response->successful()) {
                        return $response->json();
                    }
                }
            }

            Log::error('Error updating loan request', [
                'uuid' => $uuid,
                'status' => $response->status(),
                'response' => $response->json()
            ]);
            return $response->json();
        } catch (\Exception $e) {
            Log::error('Error updating loan request', [
                'uuid' => $uuid,
                'error' => $e->getMessage(),
                'request_data' => $data
            ]);
            return null;
        }
    }

    public function validationRequest($uuid){
        if (!$this->ensureValidToken()) {
            return null;
        }
        try {

            $response = Http::withHeaders([
                'Accept-Language' => 'en',
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json'
            ])->post($this->baseUrl . '/loan/'. $uuid . '/iranian-credit-query/');



            if ($response->successful()) {
                return $response->json();
            }

            // If token is invalid, try to refresh and retry once
            if ($response->status() === 401) {
                if ($this->refreshToken()) {
                    $response = Http::withHeaders([
                        'Accept-Language' => 'en',
                        'Authorization' => 'Bearer ' . $this->accessToken,
                        'Content-Type' => 'application/json'
                    ])->post($this->baseUrl . '/loan/'. $uuid . '/iranian-credit-query/');


                    if ($response->successful()) {
                        return $response->json();
                    }
                }
            }


            return $response->json();
        } catch (\Exception $e) {
            Log::error('Error creating loan request', [
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    public function verifyValdationOTP($uuid, $otp)
    {
        if (!$this->ensureValidToken()) {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Accept-Language' => 'en',
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json'
                ])->patch($this->baseUrl . '/loan/' . $uuid . '/iranian-credit-query/', [
                    'otp' => $otp
            ]);

            Log::info('Baloan OTP verification response', [
                'uuid' => $uuid,
                'status' => $response->status(),
                'response' => $response->json()
            ]);

            if ($response->status() === 200) {
                return [
                    'status' => 'success',
                    'data' => $response->json()
                ];
            }

            // If token is invalid, try to refresh and retry once
            if ($response->status() === 401) {
                if ($this->refreshToken()) {
                    $response = Http::withHeaders([
                        'Accept-Language' => 'en',
                        'Authorization' => 'Bearer ' . $this->accessToken,
                        'Content-Type' => 'application/json'
                    ])->patch($this->baseUrl . '/loan/' . $uuid . '/iranian-credit-query/', [
                        'otp' => $otp
                    ]);
                    Log::info('Baloan OTP verification retry response', [
                        'uuid' => $uuid,
                        'status' => $response->status(),
                        'response' => $response->json()
                    ]);


                    if ($response->status() === 200) {

                        return [
                            'status' => 'success',
                            'data' => $response->json()
                        ];
                    }
                }
            }

            Log::error('Failed to verify Iranian credit query', [
                'uuid' => $uuid,
                'status' => $response->status(),
                'response' => $response->json()
            ]);
            return $response->json();
        } catch (\Exception $e) {
            Log::error('Error verifying Iranian credit query', [
                'uuid' => $uuid,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    public function getLoanCollateral($uuid)
    {
        if (!$this->ensureValidToken()) {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Accept-Language' => 'en',
                'Authorization' => 'Bearer ' . $this->accessToken
            ])->get($this->baseUrl . '/loan/' . $uuid . '/collateral/');

            if ($response->successful()) {
                return $response->json();
            }

            // If token is invalid, try to refresh and retry once
            if ($response->status() === 401) {
                if ($this->refreshToken()) {
                    $response = Http::withHeaders([
                        'Accept-Language' => 'en',
                        'Authorization' => 'Bearer ' . $this->accessToken
                    ])->get($this->baseUrl . '/loan/' . $uuid . '/collateral/');

                    if ($response->successful()) {
                        return $response->json();
                    }
                }
            }

            Log::error('Failed to get loan collateral', [
                'status' => $response->status(),
                'response' => $response->json()
            ]);
            return $response->json();
        } catch (\Exception $e) {
            Log::error('Error getting loan collateral', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    public function handleCallback($callbackData)
    {
        if (!$this->ensureValidToken()) {
            return null;
        }

        try {
            Log::info('Received Balon callback', [
                'callback_data' => $callbackData
            ]);

            // Validate required fields
            if (!isset($callbackData['uuid']) || !isset($callbackData['state'])) {
                Log::error('Invalid callback data', [
                    'callback_data' => $callbackData
                ]);
                return [
                    'status' => 'error',
                    'message' => 'Invalid callback data'
                ];
            }

            // Process different states
            switch ($callbackData['state']) {
                case 'loan_filled':
                    // Handle loan filled state
                    try {
                        $balonRequest = Balon::where('uuid', $callbackData['uuid'])->first();

                        if ($balonRequest) {
                            $balonRequest->update(['status' => 'loan_filled']);

                            Log::info('Updated BalonRequest status to loan_filled', [
                                'uuid' => $callbackData['uuid'],
                                'request_id' => $balonRequest->id
                            ]);
                        } else {
                            Log::warning('BalonRequest not found for callback', [
                                'uuid' => $callbackData['uuid']
                            ]);
                        }
                    } catch (\Exception $e) {
                        Log::error('Error updating BalonRequest step', [
                            'uuid' => $callbackData['uuid'],
                            'error' => $e->getMessage()
                        ]);
                    }
                    break;

                case 'blocked':
                    // Handle blocked state with reason
                    if (isset($callbackData['reason'])) {
                        Log::warning('Loan blocked', [
                            'uuid' => $callbackData['uuid'],
                            'reason' => $callbackData['reason']
                        ]);
                        $balonRequest = Balon::where('uuid', $callbackData['uuid'])->first();
                        $balonRequest->update(['status' => 'blocked']);
                        $balonRequest->update(['reason' => $callbackData['reason']]);
                        $user = User::find($balonRequest->user_id);
                        if ($user && !empty($user->phone)) {
                            try {
                                $message = 'درخواست شما به دلیل زیر از سمت بانک بلاک شد.' . "\n" . $callbackData['reason'] . "\n" . 'panel.bayand.ir' . "\n\n";
                                $message .= 'بایند';
                                $this->sendSMS($user->phone, $message);
                                $smsLog = new SmsLogs();
                                $smsLog->balon_request_id = $balonRequest->id;
                                $smsLog->text = $message;
                                $smsLog->save();
                            } catch (\Throwable $e) {
                                Log::error('Failed to send user_verified SMS', [
                                    'uuid' => $callbackData['uuid'],
                                    'user_id' => $balonRequest->user_id,
                                    'error' => $e->getMessage()
                                ]);
                            }
                        }

                        $balonReasonLog = new ModelsBalonReasonLogs();
                        $balonReasonLog->balon_request_id = $balonRequest->id;
                        $balonReasonLog->reason = $callbackData['reason'];
                        $balonReasonLog->save();


                    }
                    break;

                case 'cheque_image_need_verification':
                    $balonRequest = Balon::where('uuid', $callbackData['uuid'])->first();

                    if ($balonRequest) {
                        $balonRequest->update(['status' => 'cheque_image_need_verification']);

                        Log::info('Updated BalonRequest status to cheque_image_need_verification', [
                            'uuid' => $callbackData['uuid'],
                            'request_id' => $balonRequest->id
                        ]);
                    } else {
                        Log::warning('BalonRequest not found for callback', [
                            'uuid' => $callbackData['uuid']
                        ]);
                    }
                    break;

                case 'user_need_correction':
                    // Handle fields that need correction
                    if (isset($callbackData['need_to_correct_fields'])) {
                        Log::info('Fields need correction', [
                            'uuid' => $callbackData['uuid'],
                            'fields' => $callbackData['need_to_correct_fields'],
                            'response' => $callbackData
                        ]);

                        $balonRequest = Balon::where('uuid', $callbackData['uuid'])->first();

                        if ($balonRequest) {
                            $balonRequest->update(['status' => 'need_to_correct_fields']);
                            $balonRequest->update(['bayand_confirm' => 'rejected']);
                            $balonRequest->update(['need_correction' => $callbackData['need_to_correct_fields']]);
                             //check if need_correction.amount or need_correction.loan_due is in need_correction array
                             if(in_array('amount', $callbackData['need_to_correct_fields']) || in_array('loan_due', $callbackData['need_to_correct_fields'])){
                                $balonRequest->update(['step' => 3]);
                            } else {
                                $balonRequest->update(['step' => 4]);
                            }


                            // Send SMS to user with reason if available
                            if (!empty($callbackData['reason'])) {

                                $balonRequest->update(['reason' => $callbackData['reason']]);
                                $user = User::find($balonRequest->user_id);
                                if ($user && !empty($user->phone)) {
                                    try {
                                        $message = 'کاربر عزیز، درخواست اعتبار شما در پلتفرم بایند در وضعیت نیاز به اصلاح مدارک قرار گرفته است. لطفا جهت ویرایش به پنل کاربری مراجعه کنید.' . "\n" . 'panel.bayand.ir' . "\n\n";
                                        $message .= 'بایند';
                                        $this->sendSMS($user->phone, $message);
                                        $smsLog = new SmsLogs();
                                        $smsLog->balon_request_id = $balonRequest->id;
                                        $smsLog->text = $message;
                                        $smsLog->save();
                                    } catch (\Throwable $e) {
                                        Log::error('Failed to send correction SMS', [
                                            'uuid' => $callbackData['uuid'],
                                            'user_id' => $balonRequest->user_id,
                                            'error' => $e->getMessage()
                                        ]);
                                    }
                                }

                                $balonReasonLog = new ModelsBalonReasonLogs();
                                $balonReasonLog->balon_request_id = $balonRequest->id;
                                $balonReasonLog->reason = $callbackData['reason'];
                                $balonReasonLog->save();
                            }


                            Log::info('Updated BalonRequest status to need_to_correct_fields', [
                                'uuid' => $callbackData['uuid'],
                                'request_id' => $balonRequest->id
                            ]);
                        } else {
                            Log::warning('BalonRequest not found for callback', [
                                'uuid' => $callbackData['uuid']
                            ]);
                        }
                    }
                    break;

                case 'user_verified':
                    // Update step to 6 when user is verified
                    try {
                        $balonRequest = Balon::where('uuid', $callbackData['uuid'])->first();

                        if ($balonRequest) {
                            $balonRequest->update(['status' => 'user_verified']);
                            $balonRequest->update(['step' => 6]);
                            $user = User::find($balonRequest->user_id);
                                if ($user && !empty($user->phone)) {
                                    try {
                                        $message = 'کاربر عزیز مدارک درآمدی مورد تایید بانک قرار گرفته است. لطفا جهت ادامه فرآیند دریافت اعتبار به پلتفرم بایند مراجعه نمایید.' . "\n" . 'panel.bayand.ir' . "\n\n";
                                        $message .= 'بایند';
                                        $this->sendSMS($user->phone, $message);
                                        $smsLog = new SmsLogs();
                                        $smsLog->balon_request_id = $balonRequest->id;
                                        $smsLog->text = $message;
                                        $smsLog->save();
                                    } catch (\Throwable $e) {
                                        Log::error('Failed to send user_verified SMS', [
                                            'uuid' => $callbackData['uuid'],
                                            'user_id' => $balonRequest->user_id,
                                            'error' => $e->getMessage()
                                        ]);
                                    }
                                }

                        } else {
                            Log::warning('BalonRequest not found for callback', [
                                'uuid' => $callbackData['uuid']
                            ]);
                        }
                    } catch (\Exception $e) {
                        Log::error('Error updating BalonRequest step', [
                            'uuid' => $callbackData['uuid'],
                            'error' => $e->getMessage()
                        ]);
                    }
                    break;

                    case 'loan_paid':
                        // Update step to 6 when user is verified
                        try {
                            $balonRequest = Balon::where('uuid', $callbackData['uuid'])->first();

                            if ($balonRequest) {
                                $balonRequest->update(['status' => 'loan_paid']);
                                $userCredit = new UserCredit();
                                $userCredit->user_loan_id = 0;
                                $userCredit->user_id = $balonRequest->user_id;
                                $userCredit->credit_received = $balonRequest->requested_credit;
                                $userCredit->credit_amount = $balonRequest->requested_credit;
                                $userCredit->received_date = now();
                                $userCredit->vendor_id = $balonRequest->shop_id;
                                $userCredit->save();
                                Log::info('Updated BalonRequest status to loan_paid', [
                                    'uuid' => $callbackData['uuid'],
                                    'request_id' => $balonRequest->id
                                ]);
                            } else {
                                Log::warning('BalonRequest not found for callback loan_paid', [
                                    'uuid' => $callbackData['uuid']
                                ]);
                            }
                        } catch (\Exception $e) {
                            Log::error('Error updating BalonRequest step', [
                                'uuid' => $callbackData['uuid'],
                                'error' => $e->getMessage()
                            ]);
                        }
                        break;
                    case 'cheque_need_correction':
                        try {
                            $balonRequest = Balon::where('uuid', $callbackData['uuid'])->first();

                            if ($balonRequest) {
                                $balonRequest->update(['status' => 'cheque_need_correction']);
                                $balonRequest->update(['need_correction' => $callbackData['need_to_correct_fields']]);
                                if (isset($callbackData['reason'])) {
                                    Log::warning('Cheque need correction', [
                                        'uuid' => $callbackData['uuid'],
                                        'cheque_reason' => $callbackData['reason']
                                    ]);
                                    $balonRequest->update(['cheque_reason' => $callbackData['reason']]);
                                }
                                $user = User::find($balonRequest->user_id);
                                if ($user && !empty($user->phone)) {
                                    try {
                                        $message = 'کاربر عزیز چک شما مورد تایید بانک قرار نگرفته است. لطفا جهت ادامه فرآیند دریافت اعتبار به پلتفرم بایند مراجعه نمایید.' . "\n" . 'panel.bayand.ir' . "\n\n";
                                        $message .= 'بایند';
                                        $this->sendSMS($user->phone, $message);
                                        $smsLog = new SmsLogs();
                                        $smsLog->balon_request_id = $balonRequest->id;
                                        $smsLog->text = $message;
                                        $smsLog->save();
                                    } catch (\Throwable $e) {
                                        Log::error('Failed to send user_verified SMS', [
                                            'uuid' => $callbackData['uuid'],
                                            'user_id' => $balonRequest->user_id,
                                            'error' => $e->getMessage()
                                        ]);
                                    }
                                }
                                $balonReasonLog = new ModelsBalonReasonLogs();
                                $balonReasonLog->balon_request_id = $balonRequest->id;
                                $balonReasonLog->reason = $callbackData['reason'];
                                $balonReasonLog->save();
                                Log::info('Updated BalonRequest status to cheque_need_correction', [
                                    'uuid' => $callbackData['uuid'],
                                    'request_id' => $balonRequest->id
                                ]);
                            } else {
                                Log::warning('BalonRequest not found for callback', [
                                    'uuid' => $callbackData['uuid']
                                ]);
                            }
                        } catch (\Exception $e) {
                            Log::error('Error updating BalonRequest step', [
                                'uuid' => $callbackData['uuid'],
                                'error' => $e->getMessage()
                            ]);
                        }
                        break;

                        case 'cheque_verified':
                            try {
                                $balonRequest = Balon::where('uuid', $callbackData['uuid'])->first();

                                if ($balonRequest) {
                                    $balonRequest->update(['status' => 'cheque_verified']);
                                    Log::info('Updated BalonRequest status to cheque_verified', [
                                        'uuid' => $callbackData['uuid'],
                                        'request_id' => $balonRequest->id
                                    ]);
                                } else {
                                    Log::warning('BalonRequest not found for callback', [
                                        'uuid' => $callbackData['uuid']
                                    ]);
                                }
                            } catch (\Exception $e) {
                                Log::error('Error updating BalonRequest step', [
                                    'uuid' => $callbackData['uuid'],
                                    'error' => $e->getMessage()
                                ]);
                            }
                        break;

                        case 'cheque_uploaded':
                            try {
                                $balonRequest = Balon::where('uuid', $callbackData['uuid'])->first();

                                if ($balonRequest) {
                                    $balonRequest->update(['status' => 'cheque_uploaded']);
                                    $balonRequest->update(['step' => 8]);
                                    Log::info('Updated BalonRequest status to cheque_uploaded', [
                                        'uuid' => $callbackData['uuid'],
                                        'request_id' => $balonRequest->id
                                    ]);
                                    $user = User::find($balonRequest->user_id);
                                    if ($user && !empty($user->phone)) {
                                        try {
                                            $message = 'کاربر عزیز چک شما مورد تایید بانک قرار گرفت. لطفا جهت ادامه فرآیند دریافت اعتبار به پلتفرم بایند مراجعه نمایید.' . "\n" . 'panel.bayand.ir' . "\n\n";
                                            $message .= 'بایند';
                                            $this->sendSMS($user->phone, $message);
                                            $smsLog = new SmsLogs();
                                            $smsLog->balon_request_id = $balonRequest->id;
                                            $smsLog->text = $message;
                                            $smsLog->save();
                                        } catch (\Throwable $e) {
                                            Log::error('Failed to send cheque_uploaded SMS', [
                                                'uuid' => $callbackData['uuid'],
                                                'user_id' => $balonRequest->user_id,
                                                'error' => $e->getMessage()
                                            ]);
                                        }
                                    }
                                } else {
                                    Log::warning('BalonRequest not found for callback', [
                                        'uuid' => $callbackData['uuid']
                                    ]);
                                }
                            } catch (\Exception $e) {
                                Log::error('Error updating BalonRequest step', [
                                    'uuid' => $callbackData['uuid'],
                                    'error' => $e->getMessage()
                                ]);
                            }
                            break;

                default:
                    Log::info('Unknown loan state', [
                        'uuid' => $callbackData['uuid'],
                        'state' => $callbackData['state']
                    ]);
            }

            return [
                'status' => 'success',
                'message' => 'Callback processed successfully'
            ];

        } catch (\Exception $e) {
            Log::error('Error processing Balon callback', [
                'error' => $e->getMessage(),
                'callback_data' => $callbackData,
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'status' => 'error',
                'message' => 'Error processing callback'
            ];
        }
    }

    public function sendCollateral($uuid, $data)
    {
        if (!$this->ensureValidToken()) {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Accept-Language' => 'en',
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json'
            ])->post($this->baseUrl . '/loan/' . $uuid . '/collateral/', $data);

            if ($response->successful()) {
                return $response->json();
            }

            // If token is invalid, try to refresh and retry once
            if ($response->status() === 401) {
                if ($this->refreshToken()) {
                    $response = Http::withHeaders([
                        'Accept-Language' => 'en',
                        'Authorization' => 'Bearer ' . $this->accessToken,
                        'Content-Type' => 'application/json'
                    ])->post($this->baseUrl . '/loan/' . $uuid . '/collateral/', $data);

                    if ($response->successful()) {
                        return $response->json();
                    }
                }
            }

            Log::error('Failed to send collateral', [
                'uuid' => $uuid,
                'status' => $response->status(),
                'response' => $response->json()
            ]);
            return $response->json();
        } catch (\Exception $e) {
            Log::error('Error sending collateral', [
                'uuid' => $uuid,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    public function editCollateral($uuid, $data)
    {
        if (!$this->ensureValidToken()) {
            return null;
        }

        try {
            $http = \Illuminate\Support\Facades\Http::withHeaders([
                'Accept-Language' => 'en',
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json'
            ]);
            $url = $this->baseUrl . '/loan/' . $uuid . '/collateral/';
            $response = $http->patch($url, $data);

            if ($response->successful()) {
                return $response->json();
            }

            // If token is invalid, try to refresh and retry once
            if ($response->status() === 401) {
                if ($this->refreshToken()) {
                    $http = \Illuminate\Support\Facades\Http::withHeaders([
                        'Accept-Language' => 'en',
                        'Authorization' => 'Bearer ' . $this->accessToken,
                        'Content-Type' => 'application/json'
                    ]);
                    $response = $http->patch($url, $data);
                    if ($response->successful()) {
                        return $response->json();
                    }
                }
            }

            \Illuminate\Support\Facades\Log::error('Failed to edit collateral', [
                'uuid' => $uuid,
                'status' => $response->status(),
                'response' => $response->json()
            ]);
            return $response->json();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error editing collateral', [
                'uuid' => $uuid,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    public function getContract($uuid)
    {
        if (!$this->ensureValidToken()) {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Accept-Language' => 'en',
                'Authorization' => 'Bearer ' . $this->accessToken
            ])->get($this->baseUrl . '/loan/' . $uuid . '/contract/');

            if ($response->successful()) {
                return $response->json();
            }

            // If token is invalid, try to refresh and retry once
            if ($response->status() === 401) {
                if ($this->refreshToken()) {
                    $response = Http::withHeaders([
                        'Accept-Language' => 'en',
                        'Authorization' => 'Bearer ' . $this->accessToken
                    ])->get($this->baseUrl . '/loan/' . $uuid . '/contract/');

                    if ($response->successful()) {
                        return $response->json();
                    }
                }
            }

            Log::error('Failed to get contract', [
                'uuid' => $uuid,
                'status' => $response->status(),
                'response' => $response->json()
            ]);
            return $response->json();
        } catch (\Exception $e) {
            Log::error('Error getting contract', [
                'uuid' => $uuid,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    public function contractOTP($uuid)
    {
        if (!$this->ensureValidToken()) {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Accept-Language' => 'en',
                'Authorization' => 'Bearer ' . $this->accessToken
            ])->post($this->baseUrl . '/loan/' . $uuid . '/contract/');

            if ($response->successful()) {
                return $response->json();
            }

            // If token is invalid, try to refresh and retry once
            if ($response->status() === 401) {
                if ($this->refreshToken()) {
                    $response = Http::withHeaders([
                        'Accept-Language' => 'en',
                        'Authorization' => 'Bearer ' . $this->accessToken
                    ])->post($this->baseUrl . '/loan/' . $uuid . '/contract/');

                    if ($response->successful()) {
                        return $response->json();
                    }
                }
            }

            Log::error('Failed to contract OTP send', [
                'uuid' => $uuid,
                'status' => $response->status(),
                'response' => $response->json()
            ]);
            return $response->json();
        } catch (\Exception $e) {
            Log::error('Error getting contract', [
                'uuid' => $uuid,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    public function verifyContractOtp($uuid, $data)
    {
        if (!$this->ensureValidToken()) {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Accept-Language' => 'en',
                'Authorization' => 'Bearer ' . $this->accessToken
            ])->patch($this->baseUrl . '/loan/' . $uuid . '/contract/' , [
                'otp' => $data
            ]);

            if ($response->status() === 200) {
                return $response->json();
            }

            // If token is invalid, try to refresh and retry once
            if ($response->status() === 401) {
                if ($this->refreshToken()) {
                    $response = Http::withHeaders([
                        'Accept-Language' => 'en',
                        'Authorization' => 'Bearer ' . $this->accessToken
                    ])->patch($this->baseUrl . '/loan/' . $uuid . '/contract/' ,  [
                        'otp' => $data
                    ]);

                    if ($response->status() === 200) {
                        return $response->json();
                    }
                }
            }

            Log::error('Failed to verify contract otp', [
                'uuid' => $uuid,
                'status' => $response->status(),
                'response' => $response->json()
            ]);
            return $response->json();
        } catch (\Exception $e) {
            Log::error('Error  verify contract otp', [
                'uuid' => $uuid,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    public function getBalonStatus($uuid)
    {
        if (!$this->ensureValidToken()) {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Accept-Language' => 'en',
                'Authorization' => 'Bearer ' . $this->accessToken
            ])->get($this->baseUrl . '/loan/' . $uuid);

            if ($response->successful()) {
                return $response->json();
            }

            // If token is invalid, try to refresh and retry once
            if ($response->status() === 401) {
                if ($this->refreshToken()) {
                    $response = Http::withHeaders([
                        'Accept-Language' => 'en',
                        'Authorization' => 'Bearer ' . $this->accessToken
                    ])->get($this->baseUrl . '/loan/' . $uuid);

                    if ($response->successful()) {
                        return $response->json();
                    }
                }
            }

            Log::error('Failed to get status', [
                'uuid' => $uuid,
                'status' => $response->status(),
                'response' => $response->json()
            ]);
            return $response->json();
        } catch (\Exception $e) {
            Log::error('Error getting contract', [
                'uuid' => $uuid,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }
}


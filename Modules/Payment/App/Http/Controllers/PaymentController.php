<?php

namespace Modules\Payment\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Payment\App\Services\ZarinpalService;
use Modules\Payment\App\Services\MellatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Balon\App\Models\Balon;
use Modules\Payment\App\Models\PaymentGateway;
use Modules\Payment\App\Models\Mellat;
use Modules\Loan\App\Models\LoanRequest;
use Modules\Loan\App\Models\UserCredit;

class PaymentController extends Controller
{
    public function __construct(
        protected ZarinpalService $zarinpalService
    ) {}

    public function createPayment(Request $request)
    {
        $amount = $request->amount;
        $description = $request->description;
        $type = $request->type;
        $userId = Auth::user()->id;
        $gateway = $request->gateway ?? 'zarinpal'; // Default to zarinpal

        if ($gateway === 'mellat') {
            return $this->createMellatPayment($amount, $description, $type, $userId);
        } else {
            return $this->createZarinpalPayment($amount, $description, $type, $userId);
        }
    }

    private function createZarinpalPayment($amount, $description, $type, $userId)
    {
        $response = $this->zarinpalService->createPaymentRequest(
            amount: $amount,
            description: $description,
            callbackUrl: route('payment.verify'),
            mobile: '09121111111',
            email: 'a@a.com',
            currency: 'IRR'
        );
        
        $payment = new PaymentGateway();
        $payment->user_id = $userId;
        $payment->auth = $response['auth'];
        $payment->amount = $amount;
        $payment->type = $type;
        $payment->description = $description;
        $payment->save();

        return response()->json([
            'redirect_url' => $response['redirectUrl'],
            'auth' => $response['auth'],
            'success' => true,
            'gateway' => 'zarinpal'
        ]);
    }

    private function createMellatPayment($amount, $description, $type, $userId)
    {
        // Get MellatService from container (lazy loading)
        $mellatService = app(MellatService::class);
        
        $response = $mellatService->createPaymentRequest(
            amount: $amount,
            description: $description,
            callbackUrl: route('payment.verify'),
            orderId: 'ORD' . time() . $userId,
            mobile: '09121111111',
            email: 'a@a.com'
        );

        if ($response['success']) {
            $payment = new Mellat();
            $payment->user_id = $userId;
            $payment->order_id = $response['order_id'];
            $payment->ref_id = $response['ref_id'];
            $payment->amount = $amount;
            $payment->type = $type;
            $payment->description = $description;
            $payment->status = false;
            $payment->save();

            return response()->json([
                'redirect_url' => $response['redirect_url'],
                'ref_id' => $response['ref_id'],
                'order_id' => $response['order_id'],
                'success' => true,
                'gateway' => 'mellat'
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => $response['message'],
                'gateway' => 'mellat'
            ], 400);
        }
    }

    public function verifyPayment(Request $request)
    {
        // Check if this is a Mellat callback
        if ($request->has('RefId') && $request->has('ResCode')) {
            return $this->verifyMellatPayment($request);
        } else {
            return $this->verifyZarinpalPayment($request);
        }
    }

    private function verifyZarinpalPayment(Request $request)
    {
        try {
            $authority = $request->get('Authority');
            $status = $request->get('Status');

            if ($status !== 'OK') {
                return redirect(config('app.frontend_url') . '/payment/result?success=false&message=دوباره تلاش نمایید');
            }

            // Get the payment record from database
            $payment = PaymentGateway::where('auth', $authority)->first();
            
            if (!$payment) {
                return redirect(config('app.frontend_url') . '/payment/result?success=false&message=No matching transaction found for this authority code');
            }

            $verification = $this->zarinpalService->verifyPayment(
                $payment->amount,
                $authority
            );

            if ($verification['success']) {
                // Update payment status in database
                $payment->status = '1';
                $payment->ref_id = $verification['data']['ref_id'] ?? null;
                $payment->card_pan = $verification['data']['card_pan'] ?? null;
                $payment->fee = $verification['data']['fee'] ?? null;
                $payment->status_code = $verification['data']['code'] ?? null;
                $payment->save();

                return $this->handleSuccessfulPayment($payment, $verification['data']);
            }

            return redirect(config('app.frontend_url') . '/payment/result?success=false&message=' . urlencode($verification['errors']['message'] ?? 'Payment verification failed'));

        } catch (\Exception $e) {
            return redirect(config('app.frontend_url') . '/payment/result?success=false&message=' . urlencode('Payment Error: ' . $e->getMessage()));
        }
    }

    private function verifyMellatPayment(Request $request)
    {
        try {
            $refId = $request->get('RefId');
            $resCode = $request->get('ResCode');
            $saleOrderId = $request->get('SaleOrderId');
            $saleReferenceId = $request->get('SaleReferenceId');

            // Get the payment record from database
            $payment = Mellat::where('ref_id', $refId)->first();
            
            if (!$payment) {
                return redirect(config('app.frontend_url') . '/payment/result?success=false&message=No matching transaction found');
            }

            if ($resCode === '0') {
                // Get MellatService from container (lazy loading)
                $mellatService = app(MellatService::class);
                
                // Payment was successful, now verify it
                $verification = $mellatService->verifyPayment(
                    $refId,
                    $resCode,
                    $saleOrderId,
                    $saleReferenceId
                );

                if ($verification['success']) {
                    // Update payment status in database
                    $payment->status = true;
                    $payment->sale_reference_id = $saleReferenceId;
                    $payment->res_code = $resCode;
                    $payment->status_code = '0';
                    $payment->save();

                    return $this->handleSuccessfulPayment($payment, [
                        'ref_id' => $saleReferenceId,
                        'order_id' => $saleOrderId
                    ]);
                } else {
                    return redirect(config('app.frontend_url') . '/payment/result?success=false&message=' . urlencode($verification['message']));
                }
            } else {
                return redirect(config('app.frontend_url') . '/payment/result?success=false&message=' . urlencode('Payment failed with code: ' . $resCode));
            }

        } catch (\Exception $e) {
            return redirect(config('app.frontend_url') . '/payment/result?success=false&message=' . urlencode('Payment Error: ' . $e->getMessage()));
        }
    }

    private function handleSuccessfulPayment($payment, $verificationData)
    {
        // Check if payment is for loan validation cost
        if ($payment->type === 'Validation Cost' && strpos($payment->description, 'Validatoin cost pay for loan:') !== false) {
            // Extract loan ID from description
            $loanIdPattern = '/Validatoin cost pay for loan:(\d+)/';
            if (preg_match($loanIdPattern, $payment->description, $matches)) {
                $loanId = $matches[1];
            }

            // Find loan request with user_id and loan_id
            $loanRequest = LoanRequest::where('user_id', $payment->user_id)
                ->where('loan_id', $loanId)->where('confirmation_status', '0')
                ->first();
            
            if ($loanRequest) {
                // Update loan request validation status
                $loanRequest->validation_cost_pay = 1;
                $loanRequest->current_step = 3;
                $loanRequest->save();
            }
         
            $queryParams = http_build_query([
                'success' => 'true',
                'ref_id' => $verificationData['ref_id'] ?? null,
                'pay_amount' => $payment->amount,
                'payment_type' => $payment->type,
                'loan_id' => $loanId,
            ]);

        } else if ($payment->type === 'Validation Cost' && strpos($payment->description, 'Validatoin cost pay for baloan. user id:') !== false) {

            $baloanRequest = new Balon();
            $baloanRequest->user_id = $payment->user_id;
            $baloanRequest->step = 2;
            $baloanRequest->status = 0;
            $baloanRequest->validation_cost_pay = 1;
            $baloanRequest->save();
            
            $queryParams = http_build_query([
                'success' => 'true',
                'ref_id' => $verificationData['ref_id'] ?? null,
                'pay_amount' => $payment->amount,
                'payment_type' => $payment->type,
                'user_id' => $payment->user_id,
            ]);
        } else if ($payment->type === 'Infrastructure Cost' && strpos($payment->description, 'Infrastructure cost pay for baloan. user id:') !== false) {
            // Extract user_id from description
            $userIdPattern = '/Infrastructure cost pay for baloan\. user id:(\d+)/';
            if (preg_match($userIdPattern, $payment->description, $matches)) {
                $userId = $matches[1];
            }

            $balonRequest = Balon::where('user_id', $userId)->latest()->first();
            $balonRequest->step = 7;
            $balonRequest->infrastructure_cost_pay = 1;
            $balonRequest->save();

           
            $queryParams = http_build_query([
                'success' => 'true',
                'ref_id' => $verificationData['ref_id'] ?? null,
                'pay_amount' => $payment->amount,
                'payment_type' => $payment->type,
                'user_id' => $payment->user_id,
            ]);
        }

        return redirect(config('app.frontend_url') . '/payment/result?' . $queryParams);
    }
}
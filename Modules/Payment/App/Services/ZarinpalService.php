<?php

namespace Modules\Payment\App\Services;

use ZarinPal\Sdk\ClientBuilder;
use ZarinPal\Sdk\Options;
use ZarinPal\Sdk\ZarinPal;
use ZarinPal\Sdk\Endpoint\PaymentGateway\RequestTypes\RequestRequest;
use ZarinPal\Sdk\Endpoint\PaymentGateway\PaymentGateway;
use ZarinPal\Sdk\HttpClient\Exception\ResponseException;
use ZarinPal\Sdk\Endpoint\PaymentGateway\RequestTypes\VerifyRequest;

class ZarinpalService
{
    protected ZarinPal $zarinpal;
    protected PaymentGateway $paymentGateway;
    protected bool $sandbox;
    protected string $merchantId;

    public function __construct()
    {
        $this->merchantId = config('payment.zarinpal.merchant_id');
        $this->sandbox = config('payment.zarinpal.sandbox');
        
        $this->initializeZarinpal();
    }

    protected function initializeZarinpal(): void
    {
        $clientBuilder = new ClientBuilder();
        $clientBuilder->addPlugin(new \Http\Client\Common\Plugin\HeaderDefaultsPlugin([
            'Accept' => 'application/json',
        ]));

        $options = new Options([
            'client_builder' => $clientBuilder,
            'sandbox' => $this->sandbox,
            'merchant_id' => $this->merchantId,
        ]);

        $this->zarinpal = new ZarinPal($options);
        $this->paymentGateway = $this->zarinpal->paymentGateway();
    }

    public function createPaymentRequest(
        int $amount,
        string $description,
        string $callbackUrl,
        ?string $mobile = null,
        ?string $email = null,
        string $currency = 'IRR'
    ) {
        $request = new RequestRequest();
        $request->amount = $amount;
        $request->description = $description;
        $request->callback_url = $callbackUrl;
        $request->mobile = $mobile;
        $request->email = $email;
        $request->currency = $currency;

        try {
            $response = $this->paymentGateway->request($request);
            return ['auth' => $response->authority , 'redirectUrl' => $this->paymentGateway->getRedirectUrl($response->authority)];
        } catch (ResponseException $e) {
            throw new \RuntimeException('Zarinpal API Error: ' . $e->getMessage());
        }
    }

    public function verifyPayment(int $amount, string $authority)
    {
        try {
            $verifyRequest = new VerifyRequest();
            $verifyRequest->authority = $authority;
            $verifyRequest->amount = $amount;

            $verification = $this->paymentGateway->verify($verifyRequest);
            
            if ($verification->code === 100) {
                return [
                    'success' => true,
                    'data' => [
                        'ref_id' => $verification->ref_id,
                        'card_pan' => $verification->card_pan,
                        'fee' => $verification->fee,
                        'code' => $verification->code
                    ]
                ];
            } else if ($verification->code === 101) {
                return [
                    'success' => false,
                    'errors' => [
                        'message' => 'Payment already verified'
                    ]
                ];
            } else {
                return [
                    'success' => false,
                    'errors' => [
                        'message' => "Transaction failed with code: {$verification->code}"
                    ]
                ];
            }
        } catch (ResponseException $e) {
            return [
                'success' => false,
                'errors' => [
                    'message' => 'Payment Verification Failed: ' . $e->getErrorDetails()
                ]
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'errors' => [
                    'message' => 'Payment Error: ' . $e->getMessage()
                ]
            ];
        }
    }
}
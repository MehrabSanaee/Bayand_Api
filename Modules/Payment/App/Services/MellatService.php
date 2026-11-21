<?php

namespace Modules\Payment\App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use SoapClient;
use SoapFault;

class MellatService
{
    protected string $terminalId;
    protected string $userName;
    protected string $userPassword;
    protected bool $sandbox;
    protected string $wsdlUrl;
    protected ?SoapClient $soapClient = null;

    public function __construct()
    {
        $this->terminalId = config('payment.mellat.terminal_id') ?? '';
        $this->userName = config('payment.mellat.username') ?? '';
        $this->userPassword = config('payment.mellat.password') ?? '';
        $this->sandbox = config('payment.mellat.sandbox', true);
        
        // Validate required configuration
        if (empty($this->terminalId) || empty($this->userName) || empty($this->userPassword)) {
            throw new \RuntimeException('Mellat payment gateway configuration is incomplete. Please set MELLAT_TERMINAL_ID, MELLAT_USERNAME, and MELLAT_PASSWORD in your environment variables.');
        }
        
        // Set WSDL URL - Mellat Bank uses SOAP web services
        $this->wsdlUrl = 'https://bpm.shaparak.ir/pgwchannel/services/pgw?wsdl';
    }

    /**
     * Get SOAP client instance
     */
    protected function getSoapClient(): SoapClient
    {
        if ($this->soapClient === null) {
            // Check if SOAP extension is loaded
            if (!extension_loaded('soap')) {
                throw new \RuntimeException('SOAP extension is not loaded. Please enable SOAP extension in PHP.');
            }

            try {
                $options = [
                    'soap_version' => 1, // Use numeric value instead of SOAP_1_1 constant
                    'exceptions' => true,
                    'trace' => true,
                    'cache_wsdl' => 0, // Use numeric value instead of WSDL_CACHE_NONE constant
                    'connection_timeout' => 30,
                    'user_agent' => 'Laravel-Mellat-Service/1.0',
                ];

                // Add SSL options if verification is disabled
                if (!config('payment.mellat.verify_ssl', false)) {
                    $options['stream_context'] = stream_context_create([
                        'ssl' => [
                            'verify_peer' => false,
                            'verify_peer_name' => false,
                            'allow_self_signed' => true,
                        ],
                    ]);
                }

                $this->soapClient = new SoapClient($this->wsdlUrl, $options);
                
                Log::info('Mellat SOAP client initialized', [
                    'wsdl_url' => $this->wsdlUrl,
                    'verify_ssl' => config('payment.mellat.verify_ssl', false)
                ]);
                
            } catch (SoapFault $e) {
                Log::error('Failed to initialize Mellat SOAP client', [
                    'error' => $e->getMessage(),
                    'wsdl_url' => $this->wsdlUrl
                ]);
                throw new \RuntimeException('Failed to connect to Mellat payment gateway: ' . $e->getMessage());
            }
        }

        return $this->soapClient;
    }

    /**
     * Create payment request using SOAP
     */
    protected function createPaymentRequestSoap(
        int $amount,
        string $description,
        string $callbackUrl,
        string $orderId,
        ?string $mobile = null,
        ?string $email = null
    ) {
        // Get SOAP client
        $soapClient = $this->getSoapClient();

        // Prepare payment data for SOAP call
        $paymentData = [
            'terminalId' => $this->terminalId,
            'userName' => $this->userName,
            'userPassword' => $this->userPassword,
            'orderId' => $orderId,
            'amount' => $amount,
            'localDate' => date('Ymd'),
            'localTime' => date('His'),
            'additionalData' => $description,
            'callBackUrl' => $callbackUrl,
            'payerId' => $mobile ?? '',
        ];

        Log::info('Sending Mellat payment request via SOAP', [
            'order_id' => $orderId,
            'amount' => $amount,
            'terminal_id' => $this->terminalId
        ]);

        // Call SOAP method for payment request
        $response = $soapClient->bpPayRequest($paymentData);

        Log::info('Mellat payment response received via SOAP', [
            'response' => $response
        ]);

        // Parse the response
        if (is_array($response) && isset($response[0])) {
            $result = $response[0];
            
            if ($result === '0') {
                // Success - get refId
                $refId = $response[1] ?? '';
                
                return [
                    'success' => true,
                    'ref_id' => $refId,
                    'order_id' => $orderId,
                    'redirect_url' => 'https://bpm.shaparak.ir/pgwchannel/startpay.mellat?RefId=' . $refId,
                    'gateway_url' => 'https://bpm.shaparak.ir/pgwchannel/startpay.mellat'
                ];
            } else {
                return [
                    'success' => false,
                    'error_code' => $result,
                    'message' => $this->getErrorMessage($result)
                ];
            }
        } else {
            Log::error('Invalid response format from Mellat gateway via SOAP', [
                'response' => $response
            ]);
            return [
                'success' => false,
                'message' => 'Invalid response format from Mellat gateway'
            ];
        }
    }

    /**
     * Create payment request using HTTP (fallback method)
     */
    protected function createPaymentRequestHttp(
        int $amount,
        string $description,
        string $callbackUrl,
        string $orderId,
        ?string $mobile = null,
        ?string $email = null
    ) {
        // Prepare payment data for HTTP call
        $paymentData = [
            'TerminalId' => $this->terminalId,
            'UserName' => $this->userName,
            'UserPassword' => $this->userPassword,
            'OrderId' => $orderId,
            'Amount' => $amount,
            'LocalDate' => date('Ymd'),
            'LocalTime' => date('His'),
            'AdditionalData' => $description,
            'CallBackUrl' => $callbackUrl,
            'PayerId' => $mobile ?? '',
        ];

        $gatewayUrl = 'https://bpm.shaparak.ir/pgwchannel/startpay.mellat';

        Log::info('Sending Mellat payment request via HTTP', [
            'order_id' => $orderId,
            'amount' => $amount,
            'terminal_id' => $this->terminalId
        ]);

        // Send request to Mellat gateway
        $response = Http::timeout(30)
            ->withOptions([
                'verify' => config('payment.mellat.verify_ssl', false),
                'curl' => [
                    CURLOPT_SSL_VERIFYPEER => config('payment.mellat.verify_ssl', false),
                    CURLOPT_SSL_VERIFYHOST => config('payment.mellat.verify_ssl', false) ? 2 : 0,
                ]
            ])
            ->post($gatewayUrl, $paymentData);

        if ($response->successful()) {
            $responseData = $response->body();
            
            Log::info('Mellat Gateway Response via HTTP', [
                'url' => $gatewayUrl,
                'status_code' => $response->status(),
                'response' => $responseData,
            ]);
            
            // Check if response is HTML (error page) instead of XML
            if (strpos($responseData, '<html') !== false || strpos($responseData, '<!DOCTYPE') !== false) {
                Log::error('Mellat Gateway returned HTML instead of XML', [
                    'status_code' => $response->status(),
                    'response' => $responseData
                ]);
                return [
                    'success' => false,
                    'message' => 'Gateway returned HTML error page instead of XML response. Please check gateway URL and configuration.',
                ];
            }
            
            // Parse response (Mellat returns XML)
            $xml = simplexml_load_string($responseData);
            
            if ($xml === false) {
                Log::error('Failed to parse XML response from Mellat gateway', [
                    'response' => $responseData,
                    'xml_errors' => libxml_get_errors()
                ]);
                return [
                    'success' => false,
                    'message' => 'Failed to parse XML response from Mellat gateway. Response may be malformed.'
                ];
            }
            
            if ($xml && isset($xml->result)) {
                $result = (string)$xml->result;
                
                if ($result === '0') {
                    // Success - get refId
                    $refId = (string)$xml->refId;
                    
                    return [
                        'success' => true,
                        'ref_id' => $refId,
                        'order_id' => $orderId,
                        'redirect_url' => $gatewayUrl . '?RefId=' . $refId,
                        'gateway_url' => $gatewayUrl
                    ];
                } else {
                    return [
                        'success' => false,
                        'error_code' => $result,
                        'message' => $this->getErrorMessage($result)
                    ];
                }
            } else {
                Log::error('Invalid XML structure from Mellat gateway', [
                    'response' => $responseData,
                    'xml' => $xml ? $xml->asXML() : 'null'
                ]);
                return [
                    'success' => false,
                    'message' => 'Invalid response structure from Mellat gateway'
                ];
            }
        } else {
            return [
                'success' => false,
                'message' => 'Failed to connect to Mellat gateway',
            ];
        }
    }

    /**
     * Create payment request
     */
    public function createPaymentRequest(
        int $amount,
        string $description,
        string $callbackUrl,
        ?string $orderId = null,
        ?string $mobile = null,
        ?string $email = null
    ) {
        try {
            // Generate unique order ID if not provided
            if (!$orderId) {
                $orderId = 'ORD' . time() . rand(1000, 9999);
            }

            // Try SOAP first, fallback to HTTP if SOAP is not available
            if (extension_loaded('soap')) {
                return $this->createPaymentRequestSoap($amount, $description, $callbackUrl, $orderId, $mobile, $email);
            } else {
                Log::warning('SOAP extension not available, falling back to HTTP method');
                return $this->createPaymentRequestHttp($amount, $description, $callbackUrl, $orderId, $mobile, $email);
            }

        } catch (SoapFault $e) {
            Log::error('Mellat SOAP Error: ' . $e->getMessage(), [
                'fault_code' => $e->getCode(),
                'fault_string' => $e->faultstring ?? ''
            ]);
            return [
                'success' => false,
                'message' => 'Payment request failed: ' . $e->getMessage()
            ];
        } catch (\Exception $e) {
            Log::error('Mellat Payment Error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Payment request failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Verify payment
     */
    public function verifyPayment(string $refId, string $resCode, string $saleOrderId, string $saleReferenceId)
    {
        try {
            // Try SOAP first, fallback to HTTP if SOAP is not available
            if (extension_loaded('soap')) {
                return $this->verifyPaymentSoap($refId, $resCode, $saleOrderId, $saleReferenceId);
            } else {
                Log::warning('SOAP extension not available, falling back to HTTP method for verification');
                return $this->verifyPaymentHttp($refId, $resCode, $saleOrderId, $saleReferenceId);
            }

        } catch (SoapFault $e) {
            Log::error('Mellat SOAP Verification Error: ' . $e->getMessage(), [
                'fault_code' => $e->getCode(),
                'fault_string' => $e->faultstring ?? ''
            ]);
            return [
                'success' => false,
                'message' => 'Payment verification failed: ' . $e->getMessage()
            ];
        } catch (\Exception $e) {
            Log::error('Mellat Verification Error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Payment verification failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Verify payment using SOAP
     */
    protected function verifyPaymentSoap(string $refId, string $resCode, string $saleOrderId, string $saleReferenceId)
    {
        // Get SOAP client
        $soapClient = $this->getSoapClient();

        // Prepare verification data for SOAP call
        $verifyData = [
            'terminalId' => $this->terminalId,
            'userName' => $this->userName,
            'userPassword' => $this->userPassword,
            'orderId' => $saleOrderId,
            'saleOrderId' => $saleOrderId,
            'saleReferenceId' => $saleReferenceId,
        ];

        Log::info('Sending Mellat verification request via SOAP', [
            'sale_order_id' => $saleOrderId,
            'sale_reference_id' => $saleReferenceId,
            'terminal_id' => $this->terminalId
        ]);

        // Call SOAP method for payment verification
        $response = $soapClient->bpVerifyRequest($verifyData);

        Log::info('Mellat verification response received via SOAP', [
            'response' => $response
        ]);

        // Parse the response
        if (is_array($response) && isset($response[0])) {
            $result = $response[0];
            
            if ($result === '0') {
                // Payment verified successfully
                return [
                    'success' => true,
                    'ref_id' => $refId,
                    'sale_reference_id' => $saleReferenceId,
                    'order_id' => $saleOrderId,
                    'message' => 'Payment verified successfully'
                ];
            } else {
                return [
                    'success' => false,
                    'error_code' => $result,
                    'message' => $this->getErrorMessage($result)
                ];
            }
        } else {
            Log::error('Invalid response format from Mellat verification gateway via SOAP', [
                'response' => $response
            ]);
            return [
                'success' => false,
                'message' => 'Invalid response format from verification gateway'
            ];
        }
    }

    /**
     * Verify payment using HTTP (fallback method)
     */
    protected function verifyPaymentHttp(string $refId, string $resCode, string $saleOrderId, string $saleReferenceId)
    {
        // Prepare verification data for HTTP call
        $verifyData = [
            'TerminalId' => $this->terminalId,
            'UserName' => $this->userName,
            'UserPassword' => $this->userPassword,
            'OrderId' => $saleOrderId,
            'SaleOrderId' => $saleOrderId,
            'SaleReferenceId' => $saleReferenceId,
        ];

        $verifyUrl = 'https://bpm.shaparak.ir/pgwchannel/bpverifyrequest';

        Log::info('Sending Mellat verification request via HTTP', [
            'sale_order_id' => $saleOrderId,
            'sale_reference_id' => $saleReferenceId,
            'terminal_id' => $this->terminalId
        ]);

        $verifyResponse = Http::timeout(30)
            ->withOptions([
                'verify' => config('payment.mellat.verify_ssl', false),
                'curl' => [
                    CURLOPT_SSL_VERIFYPEER => config('payment.mellat.verify_ssl', false),
                    CURLOPT_SSL_VERIFYHOST => config('payment.mellat.verify_ssl', false) ? 2 : 0,
                ]
            ])
            ->post($verifyUrl, $verifyData);

        if ($verifyResponse->successful()) {
            $responseData = $verifyResponse->body();
            
            Log::info('Mellat Verification Response via HTTP', [
                'url' => $verifyUrl,
                'response' => $responseData,
                'status_code' => $verifyResponse->status()
            ]);
            
            // Check if response is HTML (error page) instead of XML
            if (strpos($responseData, '<html') !== false || strpos($responseData, '<!DOCTYPE') !== false) {
                Log::error('Mellat Verification Gateway returned HTML instead of XML', [
                    'response' => $responseData
                ]);
                return [
                    'success' => false,
                    'message' => 'Verification gateway returned HTML error page instead of XML response.'
                ];
            }
            
            $xml = simplexml_load_string($responseData);
            
            if ($xml === false) {
                Log::error('Failed to parse XML response from Mellat verification gateway', [
                    'response' => $responseData,
                    'xml_errors' => libxml_get_errors()
                ]);
                return [
                    'success' => false,
                    'message' => 'Failed to parse XML response from verification gateway.'
                ];
            }
            
            if ($xml && isset($xml->result)) {
                $result = (string)$xml->result;
                
                if ($result === '0') {
                    // Payment verified successfully
                    return [
                        'success' => true,
                        'ref_id' => $refId,
                        'sale_reference_id' => $saleReferenceId,
                        'order_id' => $saleOrderId,
                        'message' => 'Payment verified successfully'
                    ];
                } else {
                    return [
                        'success' => false,
                        'error_code' => $result,
                        'message' => $this->getErrorMessage($result)
                    ];
                }
            } else {
                Log::error('Invalid XML structure from Mellat verification gateway', [
                    'response' => $responseData,
                    'xml' => $xml ? $xml->asXML() : 'null'
                ]);
                return [
                    'success' => false,
                    'message' => 'Invalid response structure from verification gateway'
                ];
            }
        }

        return [
            'success' => false,
            'message' => 'Payment verification failed'
        ];
    }

    /**
     * Get error message by code
     */
    private function getErrorMessage(string $errorCode): string
    {
        $errorMessages = [
            '0' => 'موفق',
            '11' => 'شماره کارت نامعتبر است',
            '12' => 'موجودی کافی نیست',
            '13' => 'رمز دوم اشتباه است',
            '14' => 'تعداد دفعات وارد کردن رمز بیش از حد مجاز است',
            '15' => 'کارت نامعتبر است',
            '16' => 'دفعات برداشت وجه بیش از حد مجاز است',
            '17' => 'کاربر از انجام تراکنش منصرف شده است',
            '18' => 'تاریخ انقضای کارت گذشته است',
            '19' => 'مبلغ برداشت وجه بیش از حد مجاز است',
            '111' => 'صادرکننده کارت نامعتبر است',
            '112' => 'خطای سوییچ صادرکننده',
            '113' => 'پاسخ از صادرکننده دریافت نشد',
            '114' => 'دارنده کارت مجاز به انجام این تراکنش نیست',
            '21' => 'پذیرنده نامعتبر است',
            '23' => 'خطای امنیتی رخ داده است',
            '24' => 'اطلاعات کاربری پذیرنده نامعتبر است',
            '25' => 'مبلغ نامعتبر است',
            '31' => 'پاسخ نامعتبر است',
            '32' => 'فرمت اطلاعات وارد شده صحیح نمی‌باشد',
            '33' => 'حساب نامعتبر است',
            '34' => 'خطای سیستمی',
            '35' => 'تاریخ نامعتبر است',
            '41' => 'شماره درخواست تکراری است',
            '42' => 'تراکنش Sale یافت نشد',
            '43' => 'قبلا درخواست Verify داده شده است',
            '44' => 'درخواست Verify یافت نشد',
            '45' => 'تراکنش Settle شده است',
            '46' => 'تراکنش Settle نشده است',
            '47' => 'تراکنش Settle یافت نشد',
            '48' => 'تراکنش Reverse شده است',
            '49' => 'تراکنش Refund یافت نشد',
            '412' => 'شناسه قبض نادرست است',
            '413' => 'شناسه پرداخت نادرست است',
            '414' => 'سازمان صادرکننده قبض نامعتبر است',
            '415' => 'زمان جلسه کاری به پایان رسیده است',
            '416' => 'خطا در ثبت اطلاعات',
            '417' => 'شناسه پرداخت کننده نامعتبر است',
            '418' => 'اشکال در تعریف اطلاعات مشتری',
            '419' => 'تعداد دفعات ورود اطلاعات از حد مجاز گذشته است',
            '421' => 'IP نامعتبر است',
            '51' => 'تراکنش تکراری است',
            '54' => 'تراکنش مرجع موجود نیست',
            '55' => 'تراکنش نامعتبر است',
            '61' => 'خطا در واریز',
        ];

        return $errorMessages[$errorCode] ?? 'خطای نامشخص';
    }
}

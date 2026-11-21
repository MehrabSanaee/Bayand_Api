<?php

namespace Modules\Loan\App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class ValidationService
{
    protected $baseUrl;
    protected $username;
    protected $password;
    protected $accessToken;
    protected $refreshToken;
    protected $apiKey;
    protected $tokenExpiresAt;
    protected $refreshTokenExpiresAt;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('ics.api_url'), '/');
        $this->username = config('ics.username');
        $this->password = config('ics.password');
        $this->loadTokensFromCache();
    }

    protected function loadTokensFromCache()
    {
        $this->accessToken = Cache::get('ics_access_token');
        $this->refreshToken = Cache::get('ics_refresh_token');
        $this->apiKey = Cache::get('ics_api_key');
        $this->tokenExpiresAt = Cache::get('ics_token_expires_at');
        $this->refreshTokenExpiresAt = Cache::get('ics_refresh_token_expires_at');
    }

    protected function saveTokensToCache($response)
    {
        $this->accessToken = $response['access_token'];
        $this->refreshToken = $response['refresh_token'];
        $this->apiKey = $response['api_key'] ?? null;
        
        // Set expiration times
        $this->tokenExpiresAt = now()->addHours(12); // 12 hours for access token
        $this->refreshTokenExpiresAt = now()->addHours(24); // 24 hours for refresh token

        // Save to cache
        Cache::put('ics_access_token', $this->accessToken, $this->tokenExpiresAt);
        Cache::put('ics_refresh_token', $this->refreshToken, $this->refreshTokenExpiresAt);
        Cache::put('ics_api_key', $this->apiKey, $this->refreshTokenExpiresAt);
        Cache::put('ics_token_expires_at', $this->tokenExpiresAt, $this->tokenExpiresAt);
        Cache::put('ics_refresh_token_expires_at', $this->refreshTokenExpiresAt, $this->refreshTokenExpiresAt);
    }

    public function authenticate()
    {
        try {
            $response = Http::withHeaders([
                'x-version' => '2.0',
                'Content-Type' => 'application/x-www-form-urlencoded'
            ])->asForm()->post('https://app.ics24.ir/connect/token', [
                'Username' => $this->username,
                'Password' => $this->password
            ]);

            if ($response->successful()) {
                $responseData = $response->json();
                
                // Check if tokens exist in the data object
                if (!isset($responseData['data']['accessToken']) || !isset($responseData['data']['refreshToken'])) {
                    Log::error('ICS authentication response missing required tokens', [
                        'response' => $responseData
                    ]);
                    return false;
                }

                // Save tokens from the data object
                $this->saveTokensToCache([
                    'access_token' => $responseData['data']['accessToken'],
                    'refresh_token' => $responseData['data']['refreshToken'],
                    'api_key' => $responseData['data']['apiKey'] ?? null
                ]);
                return true;
            }

            Log::error('ICS authentication failed', [
                'status' => $response->status(),
                'response' => $response->json()
            ]);
           
            return false;
        } catch (\Exception $e) {
            Log::error('ICS authentication error', ['error' => $e->getMessage()]);
            return false;
        }
    }

    protected function refreshToken()
    {
        if (!$this->refreshToken || $this->refreshTokenExpiresAt->isPast()) {
            return $this->authenticate();
        }

        try {
            $response = Http::withHeaders([
                'x-version' => '2.0',
                'Content-Type' => 'application/x-www-form-urlencoded'
            ])->post($this->baseUrl . '/connect/token', [
                'grant_type' => 'refresh_token',
                'refresh_token' => $this->refreshToken
            ]);

            if ($response->successful()) {
                $this->saveTokensToCache($response->json());
                return true;
            }

            // If refresh token is invalid, try to authenticate again
            return $this->authenticate();
        } catch (\Exception $e) {
            Log::error('ICS token refresh error', ['error' => $e->getMessage()]);
            return $this->authenticate();
        }
    }

    protected function ensureValidToken()
    {
        if (!$this->accessToken || !$this->tokenExpiresAt || $this->tokenExpiresAt->isPast()) {
            if (!$this->refreshToken || $this->refreshTokenExpiresAt->isPast()) {
                return $this->authenticate();
            }
            return $this->refreshToken();
        }
        return true;
    }

    public function getAccessToken()
    {
        if ($this->ensureValidToken()) {
            return $this->accessToken;
        }
        return null;
    }

    public function getRefreshToken()
    {
        return $this->refreshToken;
    }

    public function getApiKey()
    {
        return $this->apiKey;
    }

    public function createRequest($realPersonNationalCode, $mobileNumber , $legalPersonNationalCode)
    {
        // First ensure we have valid tokens
        if (!$this->ensureValidToken()) {
            Log::error('Failed to obtain valid tokens before sending request');
            return null;
        }

        // Verify that we have the required tokens
        if (!$this->accessToken || !$this->apiKey) {
            Log::error('Missing required tokens for request', [
                'hasAccessToken' => !empty($this->accessToken),
                'hasApiKey' => !empty($this->apiKey)
            ]);
            return null;
        }

        try {
            $response = Http::withHeaders([
                'x-version' => '2.0',
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/x-www-form-urlencoded',
                'x-apikey' => $this->apiKey
            ])->asForm()->post($this->baseUrl . '/b2b/api/request', [
                'RealPersonNationalCode' => $realPersonNationalCode ,
                'MobileNumber' => $mobileNumber,
                'LegalPersonNationalCode' => $legalPersonNationalCode
            ]);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('ICS request failed', [
                'status' => $response->status(),
                'response' => $response->json()
            ]);
           
            return $response;
        } catch (\Exception $e) {
            Log::error('ICS request error', ['error' => $e->getMessage()]);
            return null;
        }
    }
    
    public function verifyRequest($hash_code, $otp)
    {
        // First ensure we have valid tokens
        if (!$this->ensureValidToken()) {
            Log::error('Failed to obtain valid tokens before verifying request');
            return null;
        }

        // Verify that we have the required tokens
        if (!$this->accessToken || !$this->apiKey) {
            Log::error('Missing required tokens for verification', [
                'hasAccessToken' => !empty($this->accessToken),
                'hasApiKey' => !empty($this->apiKey)
            ]);
            return null;
        }

        try {
            $response = Http::withHeaders([
                'x-version' => '2.0',
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/x-www-form-urlencoded',
                'x-apikey' => $this->apiKey
            ])->asForm()->post($this->baseUrl . '/b2b/api/request/' . $hash_code . '/validate', [
                'token' => $otp,
            ]);

            return $response->json();
        } catch (\Exception $e) {
            Log::error('ICS verification error', [
                'error' => $e->getMessage(),
                'url' => $url ?? null,
                'hash_code' => $hash_code
            ]);
            return null;
        }
    }

    public function getRequestStatus($hash_code)
    {
        // First ensure we have valid tokens
        if (!$this->ensureValidToken()) {
            Log::error('Failed to obtain valid tokens before getting request status');
            return null;
        }

        try {
            $response = Http::withHeaders([
                'x-version' => '2.0',
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/x-www-form-urlencoded',
                'x-apikey' => $this->apiKey
            ])->asForm()->get($this->baseUrl . '/b2b/api/request/' . $hash_code . '/status');

            return $response->json();
        } catch (\Exception $e) {
            Log::error('ICS request status error', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function getRequestDetails($report_link)
    {
       
        try {
            // Construct the proper URL with API key
            $url = $report_link . '/json?apiKey=' . $this->apiKey;

            $response = Http::withHeaders([
                'x-version' => '2.0',
                'Authorization' => 'Bearer ' . $this->accessToken,
                'x-apikey' => $this->apiKey
            ])->get($url);

         
        

            return $response->json();
        } catch (\Exception $e) {
            Log::error('ICS request details error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    public function getRequestPdf($report_link)
    {
        // Ensure tokens are valid before attempting to download
        if (!$this->ensureValidToken()) {
            Log::error('Failed to obtain valid tokens before getting PDF report');
            return null;
        }

        try {
            // Extract the request code from the report link (last path segment)
            $parts = parse_url(trim($report_link));
            $path = isset($parts['path']) ? rtrim($parts['path'], '/') : '';
            $code = $path !== '' ? substr($path, strrpos($path, '/') + 1) : '';

            if (empty($code)) {
                Log::error('Could not extract code from report link for PDF', [
                    'report_link' => $report_link,
                ]);
                return null;
            }

            // Official endpoint: /b2b/api/request/{code}/pdfReport
            $url = $this->baseUrl . '/b2b/api/request/' . rawurlencode($code) . '/pdfReport';

            $response = Http::withHeaders([
                'x-version' => '2.0',
                'Authorization' => 'Bearer ' . $this->accessToken,
                'x-apikey' => $this->apiKey
            ])->get($url);

            if (!$response->successful()) {
                Log::error('ICS PDF download failed', [
                    'status' => $response->status(),
                    'url' => $url,
                    'headers' => $response->headers(),
                    'body_preview' => substr($response->body(), 0, 256),
                ]);
                return null;
            }

            $contentType = $response->header('Content-Type');

            // If JSON, try to extract base64 content from common fields
            if (is_string($contentType) && stripos($contentType, 'application/json') !== false) {
                $json = $response->json();
                $base64 = null;
                if (is_array($json)) {
                    if (isset($json['data']) && is_string($json['data'])) {
                        $base64 = $json['data'];
                    } elseif (isset($json['pdf']) && is_string($json['pdf'])) {
                        $base64 = $json['pdf'];
                    } elseif (isset($json['content']) && is_string($json['content'])) {
                        $base64 = $json['content'];
                    }
                }

                if (empty($base64)) {
                    Log::error('ICS PDF JSON did not include base64 content', [
                        'url' => $url,
                        'json_keys' => is_array($json) ? array_keys($json) : null,
                    ]);
                    return null;
                }

                return [
                    'data' => $base64,
                    'filename' => 'credit-report.pdf',
                ];
            }

            // Otherwise treat response as binary PDF
            $binary = $response->body();
            if ($binary === '' || $binary === null) {
                Log::error('ICS PDF response body empty', [ 'url' => $url ]);
                return null;
            }

            // Optional sanity check: PDF files start with %PDF
            if (strncmp($binary, '%PDF', 4) !== 0) {
                Log::warning('ICS PDF response does not start with %PDF signature', [ 'url' => $url ]);
            }

            return [
                'data' => base64_encode($binary),
                'filename' => 'credit-report.pdf',
            ];
        } catch (\Exception $e) {
            Log::error('ICS PDF download error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    public function resendOTP($hash_code){
        // First ensure we have valid tokens
        if (!$this->ensureValidToken()) {
            Log::error('Failed to obtain valid tokens before resend OTP');
            return null;
        }

        try {
            $response = Http::withHeaders([
                'x-version' => '2.0',
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/x-www-form-urlencoded',
                'x-apikey' => $this->apiKey
            ])->asForm()->post($this->baseUrl . '/b2b/api/request/' . $hash_code . '/RenewToken');

            return $response->json();
        } catch (\Exception $e) {
            Log::error('ICS request status error', ['error' => $e->getMessage()]);
            return null;
        }
    }
}

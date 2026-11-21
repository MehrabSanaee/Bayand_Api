<?php

namespace Modules\Panel\App\Traits;

trait CurlTrait
{
    public function sendOTP($phone, $code)
    {
        $url = "http://api.kavenegar.com/v1/7944427A7639636C4C3462414C4642726E6A374566454B4969656162545A766861596F376F744D577550733D/verify/lookup.json";

        $data = [
            'receptor' => $phone,
            'token' => $code,
            'template' => 'LoginVerify'
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));

        $response = curl_exec($ch);

        if (curl_errno($ch)) {
            return curl_error($ch);
        }

        curl_close($ch);

        return json_decode($response);
    }

    public function shahkarMatch($phone, $nCode)
    {
        $url = "https://json-api.uid.ir/api/inquiry/mobile/owner/v2";
        $data = [
            "requestContext" => [
                "apiInfo" => [
                    "businessId" => "542b5a9d-5f45-4959-ab29-c72cc1f9ca70",
                    "businessToken" => "8500d1dc-3fe4-45f7-b371-067ca3feff60"
                ]
            ],
            "nationalId" => $nCode,
            "mobileNumber" => $phone
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json;charset=UTF-8'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);

        if (curl_errno($ch)) {
            return curl_error($ch);
        }

        curl_close($ch);

        return json_decode($response);
    }


    public function nameMatch($birthDate, $nCode)
    {
        $url = "https://json-api.uid.ir/api/inquiry/person/v2";
        $data = [
            "requestContext" => [
                "apiInfo" => [
                    "businessId" => "542b5a9d-5f45-4959-ab29-c72cc1f9ca70",
                    "businessToken" => "8500d1dc-3fe4-45f7-b371-067ca3feff60"
                ]
            ],
            "nationalId" => $nCode,
            "birthDate" => $birthDate
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json;charset=UTF-8'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);

        if (curl_errno($ch)) {
            return curl_error($ch);
        }

        curl_close($ch);

        return json_decode($response);
    }

    public function sendSMS($phone, $message)
    {
        $url = "http://api.kavenegar.com/v1/7944427A7639636C4C3462414C4642726E6A374566454B4969656162545A766861596F376F744D577550733D/sms/send.json";

        $data = [
            'receptor' => $phone,
            'message' => $message,
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));

        $response = curl_exec($ch);

        if (curl_errno($ch)) {
            return curl_error($ch);
        }

        curl_close($ch);

        return json_decode($response);
    }
}

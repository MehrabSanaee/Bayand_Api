<?php

return [
    'zarinpal' => [
        'merchant_id' => env('ZARINPAL_MERCHANT_ID', '67887a6d-e2f8-4de2-86b1-8db27bc171b5'),
        'sandbox' => env('ZARINPAL_SANDBOX', true),
    ],
    'mellat' => [
        'terminal_id' => env('MELLAT_TERMINAL_ID', '8365114'),
        'username' => env('MELLAT_USERNAME', '8365114'),
        'password' => env('MELLAT_PASSWORD', '26049231'),
        'sandbox' => env('MELLAT_SANDBOX', true),
        'verify_ssl' => env('MELLAT_VERIFY_SSL', false), // Set to true in production
    ]
];
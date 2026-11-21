<?php

return [
    'api_url' => env('BALOAN_API_URL', 'https://api.baloan.ir/api/v1/merchant/'),
    'username' => '2622e1d4-44ec-481c-b431-c13f92437aa7',
    'password' => '7jm01e}:6W@!._3~7zlj|x#|B)kxU]',
    'file_upload' => [
        'max_size' => 6 * 1024 * 1024, // 6MB
        'allowed_types' => ['pdf', 'jpg', 'png'],
    ],
];
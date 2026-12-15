<?php

$sandbox = filter_var(env('SSLCOMMERZ_SANDBOX', false), FILTER_VALIDATE_BOOLEAN);

return [

    /*
    |--------------------------------------------------------------------------
    | SSLCommerz payment gateway
    |--------------------------------------------------------------------------
    |
    | Live credentials are used by default. Set SSLCOMMERZ_SANDBOX=true to
    | point at the sandbox endpoints without changing any code.
    |
    */

    'sandbox' => $sandbox,

    'store_id' => env('SSLCOMMERZ_STORE_ID'),

    'store_password' => env('SSLCOMMERZ_STORE_PASSWORD'),

    'api_url' => env(
        'SSLCOMMERZ_API_URL',
        $sandbox
            ? 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php'
            : 'https://securepay.sslcommerz.com/gwprocess/v4/api.php'
    ),

    'validation_url' => env(
        'SSLCOMMERZ_VALIDATION_URL',
        $sandbox
            ? 'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php'
            : 'https://securepay.sslcommerz.com/validator/api/validationserverAPI.php'
    ),

    'currency' => env('SSLCOMMERZ_CURRENCY', 'BDT'),

    // Prefix for tran_id / merchant order numbers.
    'prefix' => env('SSLCOMMERZ_PREFIX', 'TC'),

    // Optional explicit override; defaults to route('payment.ipn').
    'ipn_url' => env('SSLCOMMERZ_IPN_URL'),

    'timeout' => (int) env('SSLCOMMERZ_TIMEOUT', 30),

    'connect_timeout' => (int) env('SSLCOMMERZ_CONNECT_TIMEOUT', 10),

];

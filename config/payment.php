<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Payment Gateway Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains the configuration for various payment gateways
    | supported by the Wings application.
    |
    */

    'default_gateway' => env('PAYMENT_DEFAULT_GATEWAY', 'stripe'),

    /*
    |--------------------------------------------------------------------------
    | Stripe Configuration
    |--------------------------------------------------------------------------
    */
    'stripe' => [
        'secret_key' => env('STRIPE_SECRET_KEY'),
        'publishable_key' => env('STRIPE_PUBLISHABLE_KEY'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'currency' => env('STRIPE_CURRENCY', 'SAR'),
        'enabled' => env('STRIPE_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | PayPal Configuration
    |--------------------------------------------------------------------------
    */
    'paypal' => [
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'client_secret' => env('PAYPAL_CLIENT_SECRET'),
        'mode' => env('PAYPAL_MODE', 'sandbox'), // sandbox or live
        'currency' => env('PAYPAL_CURRENCY', 'SAR'),
        'enabled' => env('PAYPAL_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | PayTabs Configuration (Middle East)
    |--------------------------------------------------------------------------
    */
    'paytabs' => [
        'merchant_email' => env('PAYTABS_MERCHANT_EMAIL'),
        'secret_key' => env('PAYTABS_SECRET_KEY'),
        'profile_id' => env('PAYTABS_PROFILE_ID'),
        'currency' => env('PAYTABS_CURRENCY', 'SAR'),
        'enabled' => env('PAYTABS_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Tamara Configuration (Buy Now, Pay Later)
    |--------------------------------------------------------------------------
    */
    'tamara' => [
        'api_url' => env('TAMARA_API_URL', 'https://api-sandbox.tamara.co'),
        'api_token' => env('TAMARA_API_TOKEN'),
        'merchant_id' => env('TAMARA_MERCHANT_ID'),
        'currency' => env('TAMARA_CURRENCY', 'SAR'),
        'enabled' => env('TAMARA_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Tabby Configuration (Buy Now, Pay Later)
    |--------------------------------------------------------------------------
    */
    'tabby' => [
        'api_url' => env('TABBY_API_URL', 'https://api-sandbox.tabby.ai'),
        'api_token' => env('TABBY_API_TOKEN'),
        'merchant_id' => env('TABBY_MERCHANT_ID'),
        'currency' => env('TABBY_CURRENCY', 'SAR'),
        'enabled' => env('TABBY_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Razorpay Configuration (India/Middle East)
    |--------------------------------------------------------------------------
    */
    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'currency' => env('RAZORPAY_CURRENCY', 'SAR'),
        'enabled' => env('RAZORPAY_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Square Configuration
    |--------------------------------------------------------------------------
    */
    'square' => [
        'application_id' => env('SQUARE_APPLICATION_ID'),
        'access_token' => env('SQUARE_ACCESS_TOKEN'),
        'environment' => env('SQUARE_ENVIRONMENT', 'sandbox'), // sandbox or production
        'currency' => env('SQUARE_CURRENCY', 'SAR'),
        'enabled' => env('SQUARE_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | STC Pay Configuration (Saudi Arabia)
    |--------------------------------------------------------------------------
    */
    'stc_pay' => [
        'merchant_id' => env('STC_PAY_MERCHANT_ID'),
        'api_key' => env('STC_PAY_API_KEY'),
        'api_secret' => env('STC_PAY_API_SECRET'),
        'environment' => env('STC_PAY_ENVIRONMENT', 'sandbox'), // sandbox or production
        'currency' => env('STC_PAY_CURRENCY', 'SAR'),
        'enabled' => env('STC_PAY_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Mada Configuration (Saudi Arabia)
    |--------------------------------------------------------------------------
    */
    'mada' => [
        'merchant_id' => env('MADA_MERCHANT_ID'),
        'api_key' => env('MADA_API_KEY'),
        'api_secret' => env('MADA_API_SECRET'),
        'environment' => env('MADA_ENVIRONMENT', 'sandbox'), // sandbox or production
        'currency' => env('MADA_CURRENCY', 'SAR'),
        'enabled' => env('MADA_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Apple Pay Configuration
    |--------------------------------------------------------------------------
    */
    'apple_pay' => [
        'merchant_id' => env('APPLE_PAY_MERCHANT_ID'),
        'certificate_path' => env('APPLE_PAY_CERTIFICATE_PATH'),
        'private_key_path' => env('APPLE_PAY_PRIVATE_KEY_PATH'),
        'environment' => env('APPLE_PAY_ENVIRONMENT', 'sandbox'), // sandbox or production
        'currency' => env('APPLE_PAY_CURRENCY', 'SAR'),
        'enabled' => env('APPLE_PAY_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Google Pay Configuration
    |--------------------------------------------------------------------------
    */
    'google_pay' => [
        'merchant_id' => env('GOOGLE_PAY_MERCHANT_ID'),
        'api_key' => env('GOOGLE_PAY_API_KEY'),
        'environment' => env('GOOGLE_PAY_ENVIRONMENT', 'sandbox'), // sandbox or production
        'currency' => env('GOOGLE_PAY_CURRENCY', 'SAR'),
        'enabled' => env('GOOGLE_PAY_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Paymob Configuration (Egypt/Middle East)
    |--------------------------------------------------------------------------
    */
    'paymob' => [
        'api_key' => env('PAYMOB_API_KEY'),
        'iframe_id' => env('PAYMOB_IFRAME_ID'),
        'integration_card_id' => env('PAYMOB_INTEGRATION_CARD_ID'),
        'integration_mobile_wallet_id' => env('PAYMOB_INTEGRATION_MOBILE_WALLET_ID'),
        'hmac_secret' => env('PAYMOB_HMAC_SECRET'),
        'environment' => env('PAYMOB_ENVIRONMENT', 'sandbox'), // sandbox or production
        'currency' => env('PAYMOB_CURRENCY', 'EGP'),
        'enabled' => env('PAYMOB_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | General Payment Settings
    |--------------------------------------------------------------------------
    */
    'settings' => [
        'default_currency' => env('PAYMENT_DEFAULT_CURRENCY', 'SAR'),
        'supported_currencies' => ['SAR', 'USD', 'EUR', 'GBP', 'AED', 'KWD', 'QAR', 'BHD', 'OMR'],
        'timeout' => env('PAYMENT_TIMEOUT', 30), // seconds
        'retry_attempts' => env('PAYMENT_RETRY_ATTEMPTS', 3),
        'webhook_timeout' => env('PAYMENT_WEBHOOK_TIMEOUT', 10), // seconds
    ],

    /*
    |--------------------------------------------------------------------------
    | Payment Method Mapping
    |--------------------------------------------------------------------------
    |
    | Maps internal payment methods to gateway implementations
    |
    */
    'method_mapping' => [
        'credit_card' => 'paymob',
        'debit_card' => 'paymob',
        'stc_pay' => 'stc_pay',
        'apple_pay' => 'apple_pay',
        'google_pay' => 'google_pay',
        'paypal' => 'paypal',
        'mada' => 'mada',
        'tamara' => 'tamara',
        'tabby' => 'tabby',
        'paytabs' => 'paytabs',
        'razorpay' => 'razorpay',
        'square' => 'square',
        'paymob' => 'paymob',
    ],

    /*
    |--------------------------------------------------------------------------
    | Payment Status Mapping
    |--------------------------------------------------------------------------
    |
    | Maps gateway-specific statuses to internal statuses
    |
    */
    'status_mapping' => [
        'stripe' => [
            'requires_payment_method' => 'pending',
            'requires_confirmation' => 'pending',
            'requires_action' => 'pending',
            'processing' => 'processing',
            'succeeded' => 'completed',
            'requires_capture' => 'completed',
            'canceled' => 'cancelled',
            'payment_failed' => 'failed',
        ],
        'paypal' => [
            'CREATED' => 'pending',
            'SAVED' => 'pending',
            'APPROVED' => 'processing',
            'VOIDED' => 'cancelled',
            'COMPLETED' => 'completed',
            'PAYER_ACTION_REQUIRED' => 'pending',
        ],
        'paytabs' => [
            'A' => 'completed',
            'D' => 'failed',
            'P' => 'pending',
            'V' => 'cancelled',
        ],
        'tamara' => [
            'PENDING' => 'pending',
            'APPROVED' => 'completed',
            'REJECTED' => 'failed',
            'CANCELLED' => 'cancelled',
        ],
        'paymob' => [
            'PENDING' => 'pending',
            'SUCCESS' => 'completed',
            'FAILED' => 'failed',
            'CANCELLED' => 'cancelled',
            'REFUNDED' => 'refunded',
        ],
    ],
];




<?php

return [

    'organization_name' => env('WALLET_ORGANIZATION_NAME', 'راشي ورافي'),

    // Google Wallet: issuer ID from https://pay.google.com/business/console and the
    // JSON key of a service account that has been added to that issuer.
    'google' => [
        'issuer_id' => env('GOOGLE_WALLET_ISSUER_ID'),
        'service_account_path' => env('GOOGLE_WALLET_SERVICE_ACCOUNT_PATH') ?: storage_path('app/wallet/google-service-account.json'),
    ],

    // Apple Wallet: Pass Type ID certificate (.p12) and Apple's WWDR intermediate (.pem).
    'apple' => [
        'pass_type_identifier' => env('APPLE_WALLET_PASS_TYPE_ID'),
        'team_identifier' => env('APPLE_WALLET_TEAM_ID'),
        'certificate_path' => env('APPLE_WALLET_CERTIFICATE_PATH') ?: storage_path('app/wallet/pass.p12'),
        'certificate_password' => env('APPLE_WALLET_CERTIFICATE_PASSWORD'),
        'wwdr_certificate_path' => env('APPLE_WALLET_WWDR_PATH') ?: storage_path('app/wallet/wwdr.pem'),
    ],

];

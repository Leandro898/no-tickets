<?php

$isProduction = env('APP_ENV') === 'production';

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Mercado Pago
    |--------------------------------------------------------------------------
    |
    | Aquí se almacenan las credenciales para la integración con Mercado Pago.
    | La lógica para alternar entre sandbox y producción se basa en APP_ENV.
    |
    */
    'mercadopago' => [
        // Credenciales para iniciar el flujo OAuth
        'client_id' => $isProduction ? env('MP_CLIENT_ID_PROD') : env('MP_CLIENT_ID_SANDBOX'),
        'client_secret' => $isProduction ? env('MP_CLIENT_SECRET_PROD') : env('MP_CLIENT_SECRET_SANDBOX'),
        'redirect_uri' => env('MP_REDIRECT_URI'),

        // Configuración para plataforma (access token del usuario de plataforma)
        'platform_user_id' => $isProduction ? env('MP_PLATFORM_USER_ID_PROD') : env('MP_PLATFORM_USER_ID_SANDBOX'),
        'platform_access_token' => $isProduction ? env('MERCADO_PAGO_ACCESS_TOKEN_PROD') : env('MERCADO_PAGO_ACCESS_TOKEN_SANDBOX'),
        'public_key' => $isProduction ? env('MP_PUBLIC_KEY_PROD') : env('MP_PUBLIC_KEY_SANDBOX'),
        'notification_url' => env('MERCADO_PAGO_WEBHOOK_URL'),
        'sandbox' => !$isProduction, // Se establece en true si no es producción, y false si lo es.
        'platform_fee_percentage' => env('MERCADOPAGO_PLATFORM_FEE_PERCENTAGE', 0.0),
    ],

];

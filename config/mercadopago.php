<?php

$isProduction = env('APP_ENV') === 'production';

return [

    // Credenciales para iniciar el flujo OAuth
    'client_id' => $isProduction ? env('MP_CLIENT_ID_PROD') : env('MP_CLIENT_ID_SANDBOX'),
    'client_secret' => $isProduction ? env('MP_CLIENT_SECRET_PROD') : env('MP_CLIENT_SECRET_SANDBOX'),
    'redirect_uri' => env('MP_REDIRECT_URI'),

    // Configuración para plataforma
    'platform_user_id' => $isProduction ? env('MP_PLATFORM_USER_ID_PROD') : env('MP_PLATFORM_USER_ID_SANDBOX'),
    'platform_access_token' => $isProduction ? env('MERCADO_PAGO_ACCESS_TOKEN_PROD') : env('MERCADO_PAGO_ACCESS_TOKEN_SANDBOX'),
    'public_key' => $isProduction ? env('MP_PUBLIC_KEY_PROD') : env('MP_PUBLIC_KEY_SANDBOX'),
    'notification_url' => env('MERCADO_PAGO_WEBHOOK_URL'),
    'sandbox' => ! $isProduction, // Se establece en true si no es producción, y false si lo es.
    'platform_fee_percentage' => env('MERCADOPAGO_PLATFORM_FEE_PERCENTAGE', 0.0),
];

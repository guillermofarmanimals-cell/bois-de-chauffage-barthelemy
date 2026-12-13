<?php

return [

    /*
    | demo (default): card, PayPal and Bizum record the order and charge nothing.
    | live: use the provider below when its keys are set, otherwise fall back to demo.
    */
    'payment_driver' => env('PAYMENT_DRIVER', 'demo'),

    'card_provider' => env('CARD_PROVIDER', 'redsys'),

    'indexable' => env('SITE_INDEXABLE', false),

    'bank' => [
        'holder' => env('BANK_ACCOUNT_HOLDER', 'SAS BOIS DE CHAUFFAGE BARTHELEMY'),
        'iban' => env('BANK_IBAN'),
        'bic' => env('BANK_BIC'),
    ],

    'redsys' => [
        'merchant_code' => env('REDSYS_MERCHANT_CODE'),
        'terminal' => env('REDSYS_TERMINAL', '001'),
        'secret' => env('REDSYS_SECRET_KEY'),
        'url' => env('REDSYS_URL', 'https://sis-t.redsys.es:25443/sis/realizarPago'),
        'bizum' => env('REDSYS_BIZUM', '0') === '1',
    ],

    'stripe' => [
        'secret' => env('STRIPE_SECRET_KEY'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'paypal' => [
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'secret' => env('PAYPAL_CLIENT_SECRET'),
        'env' => env('PAYPAL_ENV', 'sandbox'),
    ],

    'contact_to' => env('CONTACT_TO', 'atencionalcliente@tiendabiomasa.com'),

];

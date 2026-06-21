<?php

return [

    /*
  |--------------------------------------------------------------------------
  | Stripe API keys (test mode for development)
  |--------------------------------------------------------------------------
  |
  | Dashboard → Developers → API keys
  | pk_test_... = STRIPE_KEY
  | sk_test_... = STRIPE_SECRET
  |
  */
    'key' => env('STRIPE_KEY'),
    'secret' => env('STRIPE_SECRET'),

    'currency' => env('STRIPE_CURRENCY', 'usd'),

    /*
  | Google Pay via Stripe Payment Sheet (flutter_stripe)
  */
    'merchant_country' => env('STRIPE_MERCHANT_COUNTRY', 'US'),
    'merchant_display_name' => env('STRIPE_MERCHANT_DISPLAY_NAME', 'AdminView'),
    'google_pay_test_env' => env('STRIPE_GOOGLE_PAY_TEST_ENV', true),

    /*
    | Join this Google Group with the same account as on the test device.
    | Enables fake wallet cards when testEnv is true (no real card required).
    */
    'google_pay_test_group_url' => env(
        'STRIPE_GOOGLE_PAY_TEST_GROUP_URL',
        'https://groups.google.com/g/googlepay-test-mode-stub-data'
    ),

];

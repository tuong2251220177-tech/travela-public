<?php

return [
    'enabled' => env('SEPAY_ENABLED', false),
    'token' => env('SEPAY_API_TOKEN', ''),
    'bank_account_id' => env('SEPAY_BANK_ACCOUNT_ID', ''),
    // Explicit cutoff prevents importing old payments when first enabled.
    'start_at' => env('SEPAY_START_AT', ''),
];

<?php

return [
    // Never enabled implicitly on a public deployment.
    'enabled' => env('TRANSFER_OCR_DEMO', false),
];

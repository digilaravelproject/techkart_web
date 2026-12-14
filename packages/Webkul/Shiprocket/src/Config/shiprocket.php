<?php

return [
    'base_url' => env('SHIPROCKET_BASE_URL', 'https://apiv2.shiprocket.in/v1/external'),

    'timeout' => env('SHIPROCKET_TIMEOUT', 15),

    'token_ttl_days' => 8,
];

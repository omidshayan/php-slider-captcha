<?php

return [
    // Image directory
    'image_path' => __DIR__ . '/public/images/captcha/',

    // Puzzle dimensions
    'width'       => 320,
    'height'      => 180,
    'piece_size'  => 48,

    // Validation
    'tolerance'       => 5,
    'challenge_ttl'   => 120,
    'max_attempts'    => 3,
    'token_ttl'       => 120,

    // Image settings
    'image_quality' => 85,
    'allowed_types' => ['jpg', 'jpeg', 'png'],

    // Security
    'token_length' => 32,

    'create_rate_limit' => 10,
    'create_rate_window' => 60,

    'verify_rate_limit' => 20,
    'verify_rate_window' => 60,

    // Rate limiter
    'storage_path' => __DIR__ . '/storage/rate-limits/',
    'rate_limit_enabled' => true,

    'base_url' => '/captcha',
];

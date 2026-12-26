<?php

return [
    // Operator-controlled, never editable via CMS settings.
    'trusted_hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('CMS_TRUSTED_HOSTS', ''))))),
    'require_mfa' => env('CMS_REQUIRE_MFA', env('APP_ENV','production') === 'production'),
    'csp_mode' => env('CMS_CSP_MODE', 'report-only'),
    'csp_image_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('CMS_CSP_IMAGE_ORIGINS', ''))))),
    'uploads' => [
        'max_bytes' => 20 * 1024 * 1024,
        'max_pixels' => 16_000_000,
        'max_side' => 8192,
        'attempts_per_minute' => 12,
        'max_bytes_per_user' => (int) env('CMS_MEDIA_QUOTA_BYTES', 0), // 0 = unlimited
    ],
];

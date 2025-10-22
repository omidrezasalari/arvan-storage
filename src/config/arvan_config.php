<?php
return [
    // Preferred keys
    'aws_access_key_id' => env('AWS_ACCESS_KEY_ID', ''),
    'aws_secret_access_key' => env('AWS_SECRET_ACCESS_KEY', ''),
    'endpoint' => env('AWS_ENDPOINT', 'https://s3.ir-thr-at1.arvanstorage.com'),
    'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', true),

    // Backward-compatible keys (deprecated)
    'aws_key' => env('AWS_KEY', env('AWS_ACCESS_KEY_ID', '')),
    'aws_secret_key' => env('AWS_SECRET_KEY', env('AWS_SECRET_ACCESS_KEY', '')),
    'end_point' => env('ENDPOINT', env('AWS_ENDPOINT', 'https://s3.ir-thr-at1.arvanstorage.com')),
];

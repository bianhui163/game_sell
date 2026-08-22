<?php

return [
    'mode' => env('FACE_VERIFY_MODE', 'mock'),
    'provider' => env('FACE_VERIFY_PROVIDER', env('REAL_NAME_PROVIDER', 'aliyun')),

    'aliyun' => [
        'access_key_id' => env('ALIYUN_FACE_ACCESS_KEY_ID', env('REAL_NAME_APP_ID', '')),
        'access_key_secret' => env('ALIYUN_FACE_ACCESS_KEY_SECRET', env('REAL_NAME_APP_KEY', '')),
        'scene_id' => env('ALIYUN_FACE_SCENE_ID', ''),
        'endpoint' => env('ALIYUN_FACE_ENDPOINT', 'cloudauth.aliyuncs.com'),
    ],

    'h5_base_url' => env('FACE_H5_BASE_URL', ''),
    'return_url' => env('FACE_RETURN_URL', ''),

    'reject_minor' => filter_var(env('FACE_REJECT_MINOR', true), FILTER_VALIDATE_BOOLEAN),
];

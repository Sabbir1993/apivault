<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Native Desktop App Configuration
    |--------------------------------------------------------------------------
    |
    | Manage your native app version and download file names in one place.
    | When you release a new version, just update the values here.
    |
    */

    'native' => [
        'version' => env('NATIVE_APP_VERSION', '1.0.1'),

        'base_url' => env('NATIVE_APP_BASE_URL', '/natives'),

        'files' => [
            'windows' => env('NATIVE_APP_WINDOWS', 'ApiVault_setup_1.0.1.exe'),
            'mac'     => env('NATIVE_APP_MAC', 'ApiVault_setup_1.0.1.dmg'),
            'linux'   => env('NATIVE_APP_LINUX', 'ApiVault_setup_1.0.1.AppImage'),
        ],
    ],

];

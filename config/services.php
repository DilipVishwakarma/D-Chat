<?php

return [
    'stun' => [
        'urls' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('ICE_STUN_SERVER_URLS', 'stun:stun.l.google.com:19302'))
        ))),
    ],
    'turn' => [
        'urls' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TURN_SERVER_URLS', ''))
        ))),
        'shared_secret' => env('TURN_SHARED_SECRET'),
        'realm' => env('TURN_REALM', parse_url(env('APP_URL', ''), PHP_URL_HOST) ?: 'localhost'),
        'credential_lifetime' => (int) env('TURN_CREDENTIAL_LIFETIME', 3600),
    ],
];

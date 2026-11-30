<?php

return [
    'app_key' => env('LIBELULA_APP_KEY'),

    'registrar_deuda_url' => env(
        'LIBELULA_REGISTRAR_DEUDA_URL',
        'https://api.libelula.bo/rest/deuda/registrar'
    ),

    'callback_url' => env('LIBELULA_CALLBACK_URL'),

    'cloudflared_metrics_url' => env(
        'CLOUDFLARE_TUNNEL_METRICS_URL',
        'http://cloudflared:20241/quicktunnel'
    ),

    'consultar_pagos_url' => env(
        'LIBELULA_CONSULTAR_PAGOS_URL',
        'https://api.libelula.bo/rest/deuda/consultar_pagos'
    ),

    'timeout' => (int) env(
        'LIBELULA_TIMEOUT',
        30
    ),
];

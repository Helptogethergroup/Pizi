<?php

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => array_values(array_filter(array_merge(
        [
            'http://localhost:3000',
            'http://localhost:3001',
            'https://pizi.in',
            'https://www.pizi.in',
        ],
        // Extra browser origins for local development of the owner app
        // (e.g. http://localhost:8081). Leave unset in production.
        array_map('trim', explode(',', (string) env('CORS_EXTRA_ORIGINS', '')))
    ))),
    // No wildcard hosts: anyone can make a site on *.vercel.app or *.netlify.app. A new front end
    // goes in CORS_EXTRA_ORIGINS (comma-separated full addresses) in the env file instead.
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];

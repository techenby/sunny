<?php

return [

    'app_url' => rtrim((string) env('SUNNY_APP_URL', 'https://my.sunnyhome.app'), '/'),

    'contact_email' => env('SUNNY_CONTACT_EMAIL', 'andy@sunnyhome.app'),

    'github_url' => 'https://github.com/techenby/sunnyhome',

    'sponsor_url' => 'https://github.com/sponsors/techenby',

    'costs' => [
        'path' => resource_path('data/cloud-costs.json'),
        'services' => [
            'Domain (sunnyhome.app)' => null,
            'Nightwatch monitoring' => null,
            'Resend email' => null,
            'Bento newsletter' => null,
            'Apple Developer Program' => null,
        ],
    ],

];

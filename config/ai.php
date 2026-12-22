<?php

return [

    /*
    |--------------------------------------------------------------------------
    | AI provider
    |--------------------------------------------------------------------------
    |
    | The coach uses Anthropic only. Without a key it says it isn't set up, and
    | the rest of the app works. The names match those of laravel/ai.
    |
    */

    'default' => 'anthropic',

    'providers' => [
        'anthropic' => [
            'driver' => 'anthropic',
            'key' => env('ANTHROPIC_API_KEY'),
            'url' => env('ANTHROPIC_URL', 'https://api.anthropic.com/v1'),
            // Leaves out the web fetch header the package sends by default.
            'anthropic_beta' => '',
        ],
    ],

];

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
            'url' => 'https://api.anthropic.com/v1',
        ],
    ],

];

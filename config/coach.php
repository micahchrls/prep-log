<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Coach model
    |--------------------------------------------------------------------------
    |
    | The one Claude model behind the coach and the drafts. The prices are in
    | dollars per million tokens, which equals millionths of a dollar per token.
    | Change them together with the model.
    |
    */

    'model' => 'claude-opus-5-6',

    'input_price' => 4,
    'output_price' => 20,

    /*
    |--------------------------------------------------------------------------
    | Limits
    |--------------------------------------------------------------------------
    |
    | The dollars all people together may spend in a UTC calendar month, and
    | the requests one person may make in a day of their own timezone.
    |
    */

    'monthly_dollars' => 10,
    'daily_requests' => 30,

    // How long a request waits for its turn to check the limits.
    'lock_wait_seconds' => 5,

];

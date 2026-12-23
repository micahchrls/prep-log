<?php

use Illuminate\Mail\Transport\ResendTransport;
use Illuminate\Support\Facades\Mail;

it('can create the mailer that Laravel Cloud sets up', function () {
    config(['services.resend.key' => 're_not_a_real_key']);

    expect(Mail::mailer('resend')->getSymfonyTransport())->toBeInstanceOf(ResendTransport::class);
});

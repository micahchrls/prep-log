<?php

namespace App\Coach;

use Laravel\Ai\Gateway\Anthropic\AnthropicGateway;
use Throwable;

/** The package retries once when Anthropic is busy. The budget reserves one request, so this sends one. */
class SingleAttemptGateway extends AnthropicGateway
{
    protected function retryAfterSeconds(Throwable $exception): ?int
    {
        return null;
    }
}

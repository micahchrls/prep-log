<?php

namespace App\Coach;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;

/** Reads typed text into data. It has no tools, so it can't change anything. */
abstract class DraftAgent implements Agent, HasProviderOptions, HasStructuredOutput
{
    use Promptable;

    /** Includes the model's thinking. */
    public const MAX_TOKENS = 4000;

    public function maxTokens(): int
    {
        return self::MAX_TOKENS;
    }

    /** The package would send another request after a pause, which no budget was reserved for. */
    public function maxSteps(): int
    {
        return 1;
    }

    /**
     * @return array<string, mixed>
     */
    public function providerOptions(Lab|string $provider): array
    {
        return ['output_config' => ['effort' => 'low']];
    }
}

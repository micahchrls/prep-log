<?php

namespace App\Guidance;

use App\Enums\CheckInResult;

/**
 * What a check-in found, why, and the target it suggests, if any.
 */
final readonly class CheckInOutcome
{
    /**
     * @param  list<string>  $reasons
     */
    public function __construct(
        public CheckInResult $result,
        public array $reasons,
        public ?Macros $suggestion = null,
    ) {}
}

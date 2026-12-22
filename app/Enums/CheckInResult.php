<?php

namespace App\Enums;

enum CheckInResult: string
{
    case SwitchGoal = 'switch_goal';
    case TooEarly = 'too_early';
    case NeedsData = 'needs_data';
    case OffTarget = 'off_target';
    case Raise = 'raise';
    case Lower = 'lower';
    case AtFloor = 'at_floor';
    case ReviewTraining = 'review_training';
    case Keep = 'keep';

    /**
     * Whether the logs were good enough to judge. Only then is the check-in saved.
     */
    public function isJudged(): bool
    {
        return ! in_array($this, [self::TooEarly, self::NeedsData, self::OffTarget], true);
    }
}

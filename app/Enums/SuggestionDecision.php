<?php

namespace App\Enums;

/** How a suggested target was settled. One without a decision is still waiting. */
enum SuggestionDecision: string
{
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Expired = 'expired';
}

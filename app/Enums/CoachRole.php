<?php

namespace App\Enums;

/** Who wrote a message, in the words Anthropic uses. */
enum CoachRole: string
{
    case User = 'user';
    case Assistant = 'assistant';
}

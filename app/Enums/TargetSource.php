<?php

namespace App\Enums;

/** What set a target. */
enum TargetSource: string
{
    case Start = 'start';
    case CheckIn = 'check_in';
    case ByHand = 'by_hand';
}

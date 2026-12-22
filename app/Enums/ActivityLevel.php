<?php

namespace App\Enums;

enum ActivityLevel: string
{
    case Sitting = 'sitting';
    case Light = 'light';
    case Active = 'active';
    case VeryActive = 'very_active';
}

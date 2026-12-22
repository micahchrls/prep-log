<?php

namespace App\Enums;

enum GoalType: string
{
    case Cut = 'cut';
    case Bulk = 'bulk';
    case Recomp = 'recomp';
    case Maintenance = 'maintenance';
    case Strength = 'strength';
}

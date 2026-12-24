<?php

namespace App\Enums;

/** The muscle groups that photo reviews name and exercises train. */
enum MuscleGroup: string
{
    case Chest = 'chest';
    case Shoulders = 'shoulders';
    case Biceps = 'biceps';
    case Triceps = 'triceps';
    case Forearms = 'forearms';
    case UpperBack = 'upper_back';
    case Lats = 'lats';
    case LowerBack = 'lower_back';
    case Abs = 'abs';
    case Glutes = 'glutes';
    case Quads = 'quads';
    case Hamstrings = 'hamstrings';
    case Calves = 'calves';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}

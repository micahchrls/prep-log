<?php

namespace App\Enums;

/** The WHO's categories for adults. */
enum BmiCategory: string
{
    case Underweight = 'underweight';
    case Healthy = 'healthy';
    case Overweight = 'overweight';
    case Obesity = 'obesity';
}

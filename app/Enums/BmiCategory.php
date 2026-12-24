<?php

namespace App\Enums;

use App\Guidance\Rules;

/** The WHO's categories for adults. */
enum BmiCategory: string
{
    case Underweight = 'underweight';
    case Healthy = 'healthy';
    case Overweight = 'overweight';
    case Obesity = 'obesity';

    public static function of(float $bmi): self
    {
        // Rounded first, so that exactly 18.5 counts whatever the floats say.
        $bmi = round($bmi, 6);

        return match (true) {
            $bmi < Rules::UNDERWEIGHT_BMI => self::Underweight,
            $bmi < 25 => self::Healthy,
            $bmi < 30 => self::Overweight,
            default => self::Obesity,
        };
    }
}

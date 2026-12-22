<?php

namespace App\Enums;

use App\Guidance\Rules;

/** Which version of the resting-calorie formula fits a person. */
enum Formula: string
{
    case Male = 'male';
    case Female = 'female';

    /**
     * The lowest calorie target anyone using this formula may have.
     */
    public function calorieFloor(): int
    {
        return Rules::CALORIE_FLOORS[$this->value];
    }
}

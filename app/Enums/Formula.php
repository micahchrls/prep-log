<?php

namespace App\Enums;

/** Which version of the resting-calorie formula fits a person. */
enum Formula: string
{
    case Male = 'male';
    case Female = 'female';
}

<?php

namespace App\Enums;

/**
 * Where on the body a measurement is taken.
 */
enum MeasurementSite: string
{
    case Waist = 'waist';
    case Chest = 'chest';
    case Arm = 'arm';
    case Thigh = 'thigh';

    /**
     * The field and column that hold it.
     */
    public function field(): string
    {
        return $this->value.'_cm';
    }
}

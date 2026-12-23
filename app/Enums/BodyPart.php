<?php

namespace App\Enums;

/** The parts of the Body screen, in the order they show. */
enum BodyPart: string
{
    case Overview = 'overview';
    case Photos = 'photos';
    case Measurements = 'measurements';

    /**
     * What a person can open. Someone tracking only sees no figures that judge their body.
     *
     * @return list<self>
     */
    public static function availableTo(bool $trackingOnly): array
    {
        return $trackingOnly ? [self::Photos, self::Measurements] : self::cases();
    }

    public static function default(bool $trackingOnly): self
    {
        return $trackingOnly ? self::Measurements : self::Overview;
    }
}

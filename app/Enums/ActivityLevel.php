<?php

namespace App\Enums;

/** How active a usual day is, training included. App\Guidance\Rules holds the factor of each. */
enum ActivityLevel: string
{
    case Sitting = 'sitting';
    case Light = 'light';
    case Active = 'active';
    case VeryActive = 'very_active';

    public function description(): string
    {
        return match ($this) {
            self::Sitting => 'Mostly sitting: desk job, 0 to 2 workouts a week',
            self::Light => 'Light: desk job with 3 to 5 workouts a week, or on your feet part of the day',
            self::Active => 'Active: on your feet most of the day, or part of it with 6 to 7 workouts',
            self::VeryActive => 'Very active: physical job, or long hard training most days',
        };
    }

    /**
     * The choices a screen offers.
     *
     * @return list<array{value: string, text: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $level): array => ['value' => $level->value, 'text' => $level->description()],
            self::cases(),
        );
    }
}

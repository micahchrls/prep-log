<?php

namespace App\Enums;

/** How a person stands in a progress photo, in the order they are offered. */
enum PhotoPose: string
{
    case FrontRelaxed = 'front_relaxed';
    case SideRelaxed = 'side_relaxed';
    case BackRelaxed = 'back_relaxed';
    case FrontDoubleBiceps = 'front_double_biceps';
    case BackDoubleBiceps = 'back_double_biceps';
    case FrontLatSpread = 'front_lat_spread';
    case SideChest = 'side_chest';
    case SideTriceps = 'side_triceps';
    case LegsFront = 'legs_front';
    case LegsBack = 'legs_back';

    public function label(): string
    {
        return match ($this) {
            self::FrontRelaxed => 'Front relaxed',
            self::SideRelaxed => 'Side relaxed',
            self::BackRelaxed => 'Back relaxed',
            self::FrontDoubleBiceps => 'Front double biceps',
            self::BackDoubleBiceps => 'Back double biceps',
            self::FrontLatSpread => 'Front lat spread',
            self::SideChest => 'Side chest',
            self::SideTriceps => 'Side triceps',
            self::LegsFront => 'Legs front',
            self::LegsBack => 'Legs back',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $pose): array => ['value' => $pose->value, 'label' => $pose->label()], self::cases());
    }

    public function order(): int
    {
        return (int) array_search($this, self::cases(), true);
    }
}

<?php

namespace App\Guidance;

/**
 * Every number the guidance depends on, together so that they can be reviewed and changed in one place.
 *
 * They come from intent/mvp/spec.md, "Implementation Decisions".
 */
final class Rules
{
    /** How each goal's first target differs: calories against maintenance in percent, protein in g per kg. */
    public const array STARTING_TARGETS = [
        'cut' => ['caloriesChange' => -20, 'proteinPerKg' => 2.0],
        'bulk' => ['caloriesChange' => 10, 'proteinPerKg' => 1.6],
        'recomp' => ['caloriesChange' => 0, 'proteinPerKg' => 2.0],
        'maintenance' => ['caloriesChange' => 0, 'proteinPerKg' => 1.6],
        'strength' => ['caloriesChange' => 5, 'proteinPerKg' => 1.6],
    ];

    /** Resting calories times this gives maintenance calories. */
    public const array ACTIVITY_FACTORS = [
        'sitting' => 1.4,
        'light' => 1.6,
        'active' => 1.8,
        'very_active' => 2.0,
    ];

    /** The lowest calorie target, by formula. */
    public const array CALORIE_FLOORS = ['female' => 1200, 'male' => 1500];

    public const float UNDERWEIGHT_BMI = 18.5;

    /** Protein is worked out from actual weight, or from the weight at this BMI if that is lower. */
    public const int REFERENCE_BMI = 30;

    /** Shares of calories. */
    public const float STARTING_FAT_SHARE = 0.25;

    public const float LOWEST_FAT_SHARE = 0.20;

    /** Fat, then protein, give way until carbs reach this many grams. */
    public const int WANTED_CARBS = 100;

    public const float LOWEST_PROTEIN_PER_KG = 1.6;

    /** Sets with more repetitions say too little about a single heavy one. */
    public const int E1RM_MAX_REPS = 12;

    /** A day is on target within this share of its calories, and with at least this share of its protein. */
    public const float CALORIES_TOLERANCE = 0.10;

    public const float ENOUGH_PROTEIN = 0.90;

    /** Weigh-ins a week needs before its average is used. */
    public const int WEIGH_INS_PER_WEEK = 3;

    public const int KCAL_PER_KG = 7700;

    /** Of the last 14 days, how many need calories before maintenance is worked out from them. */
    public const int OWN_MAINTENANCE_DAYS = 10;

    /** How far that maintenance may be from the formula's. */
    public const float OWN_MAINTENANCE_LIMIT = 0.20;
}

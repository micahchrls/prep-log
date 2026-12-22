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

    /**
     * How far below the formula's maintenance a cut's target may go, even when maintenance came from logs.
     *
     * A judgement call: a guideline lists 30% as one way to set a deficit, but no study shows it is a safe maximum.
     */
    public const float LARGEST_CUT = 0.30;

    public const float UNDERWEIGHT_BMI = 18.5;

    /**
     * From underweight up to here, a warning comes before a cut.
     *
     * A judgement call: a large study found somewhat higher death rates at a BMI of 18.5 to 20 than at 20 to 25, but
     * that doesn't prove low weight was the cause.
     */
    public const float LOW_WEIGHT_BMI = 20.0;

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

    /** Days on a goal before its first check-in can be judged. */
    public const int FIRST_CHECK_IN_DAYS = 14;

    /** Days between judged ones. After only 7, most of the weekly rate would still come from before the last change. */
    public const int CHECK_IN_INTERVAL_DAYS = 14;

    /** Days on target that the last week needs. */
    public const int DAYS_ON_TARGET = 6;

    /** Weekly rates in percent: a change is suggested outside lowest and highest, and sized by the distance to the aim. */
    public const array WEEKLY_RATES = [
        'cut' => ['lowest' => -1.0, 'highest' => -0.5, 'aim' => -0.75],
        'bulk' => ['lowest' => 0.25, 'highest' => 0.5, 'aim' => 0.375],
        'strength' => ['lowest' => -0.25, 'highest' => 0.25, 'aim' => 0.125],
    ];

    /** Losing faster than this a week, in percent, brings a warning on every goal, and after two weeks advice to eat more. */
    public const float FASTEST_SAFE_RATE = -1.0;

    /** Centimetres off the waist that count as progress on a recomp. */
    public const float WAIST_PROGRESS_CM = 1.0;

    /** How far from the starting weight a recomp or maintenance may drift. */
    public const float WEIGHT_RANGE = 0.02;

    /** A lift has changed when it differs by more than this. */
    public const float LIFT_CHANGE = 0.01;

    /** Falling key lifts that make a cut eat more. */
    public const int FALLING_LIFTS = 2;

    /** Days on a goal before a lack of progress means anything. */
    public const int PROGRESS_DAYS = 28;

    /** Changes in kcal: from a rate, rounded to the step and kept between smallest and largest; otherwise the fixed one. */
    public const int CHANGE_STEP = 25;

    public const int SMALLEST_CHANGE = 100;

    public const int LARGEST_CHANGE = 250;

    public const int FIXED_CHANGE = 100;

    /** A target this close to the lowest one for its goal counts as at it. */
    public const int FLOOR_MARGIN = 25;

    /** Of the last 14 days, how many need calories before maintenance is worked out from them. */
    public const int OWN_MAINTENANCE_DAYS = 10;

    /** How far that maintenance may be from the formula's. */
    public const float OWN_MAINTENANCE_LIMIT = 0.20;
}

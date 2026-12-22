<?php

namespace App\Guidance;

use App\Enums\CheckInResult;
use App\Enums\GoalType;

/**
 * The fixed rules that judge a check-in. They follow intent/mvp/spec.md, "Check-in rules".
 */
final readonly class CheckInRules
{
    private function __construct(
        private CheckInFigures $figures,
        private BodyFigures $body,
        private float $weeklyRate,
    ) {}

    /**
     * The first result that applies wins.
     */
    public static function judge(CheckInFigures $figures): CheckInOutcome
    {
        if ($figures->goal === GoalType::Cut && $figures->body?->isUnderweight()) {
            return new CheckInOutcome(CheckInResult::SwitchGoal, [
                'Your average weight last week gives a BMI below 18.5, so losing more isn\'t safe.',
                'Switch to maintenance on the Goal screen. Nothing changes until you do.',
            ]);
        }

        if ($figures->daysOnGoal < Rules::FIRST_CHECK_IN_DAYS) {
            return new CheckInOutcome(CheckInResult::TooEarly, [
                sprintf(
                    'A goal can be judged from %d days after it started. So far it has been %d.',
                    Rules::FIRST_CHECK_IN_DAYS,
                    $figures->daysOnGoal,
                ),
            ]);
        }

        $missing = self::missingWeighIns($figures);

        if ($missing !== [] || $figures->body === null || $figures->weeklyRate === null) {
            return new CheckInOutcome(CheckInResult::NeedsData, $missing);
        }

        if ($figures->daysOnTarget < Rules::DAYS_ON_TARGET) {
            return new CheckInOutcome(CheckInResult::OffTarget, self::offTargetReasons($figures));
        }

        return (new self($figures, $figures->body, $figures->weeklyRate))->byGoal();
    }

    /**
     * @return list<string>
     */
    private static function missingWeighIns(CheckInFigures $figures): array
    {
        $missing = [];

        foreach (['The last 7 days have' => $figures->weighInsLastWeek, 'The 7 days before those have' => $figures->weighInsWeekBefore] as $week => $count) {
            if ($count < Rules::WEIGH_INS_PER_WEEK) {
                $missing[] = sprintf(
                    '%s %s. A check-in needs at least %d in each week. Aim for 5 to 7.',
                    $week,
                    $count === 1 ? '1 weigh-in' : "{$count} weigh-ins",
                    Rules::WEIGH_INS_PER_WEEK,
                );
            }
        }

        return $missing;
    }

    /**
     * @return list<string>
     */
    private static function offTargetReasons(CheckInFigures $figures): array
    {
        $reasons = [sprintf(
            'You were on target on %d of the last 7 days, up to yesterday. A check-in needs %d, or it can\'t tell whether the target works.',
            $figures->daysOnTarget,
            Rules::DAYS_ON_TARGET,
        )];

        if ($figures->daysWithFood < 7) {
            $reasons[] = $figures->daysWithFood === 6
                ? '1 of those days has no food logged.'
                : sprintf('%d of those days have no food logged.', 7 - $figures->daysWithFood);
        }

        $reasons[] = 'On target means within 10% of your calories, with at least 90% of your protein.';

        return $reasons;
    }

    private function byGoal(): CheckInOutcome
    {
        return match ($this->figures->goal) {
            GoalType::Recomp, GoalType::Maintenance => $this->byDistance(),
            GoalType::Cut, GoalType::Bulk, GoalType::Strength => $this->byRate(Rules::WEEKLY_RATES[$this->figures->goal->value]),
        };
    }

    /**
     * Weight decides first, and lifts count only when it is on track.
     *
     * @param  array{lowest: float, highest: float, aim: float}  $rates
     */
    private function byRate(array $rates): CheckInOutcome
    {
        $rate = round($this->weeklyRate, 6);
        $reasons = [$this->describeRate(), $this->describeAim()];
        $change = $this->changeFor($rates['aim']);

        if ($rate < $rates['lowest']) {
            return $this->raise($change, $reasons);
        }

        if ($rate > $rates['highest']) {
            return $this->lower($change, $reasons);
        }

        $reasons[] = 'Your weight is on track.';

        if ($this->figures->goal === GoalType::Cut && count($this->figures->fallingLifts) >= Rules::FALLING_LIFTS) {
            return $this->raise(Rules::FIXED_CHANGE, [
                ...$reasons,
                'These key lifts fell by more than 1% two weeks in a row: '.implode(', ', $this->figures->fallingLifts).'.',
            ]);
        }

        if ($this->figures->goal === GoalType::Strength
            && $this->figures->daysOnGoal >= Rules::PROGRESS_DAYS
            && $this->figures->liftsImproved === false) {
            return $this->raise(Rules::FIXED_CHANGE, [
                ...$reasons,
                'None of your key lifts was more than 1% better in the last two weeks than in the two weeks before.',
            ]);
        }

        return $this->keep($reasons);
    }

    /**
     * Recomp and maintenance hold a weight, so drifting away from it counts, but not while it is coming back.
     */
    private function byDistance(): CheckInOutcome
    {
        $weight = round($this->body->weightKg, 6);
        $start = $this->figures->startingWeightKg;
        $rate = round($this->weeklyRate, 6);
        $reasons = [
            sprintf(
                'Your average last week was %.1f kg. Your goal started at %.1f kg and aims to stay within 2%% of it.',
                $weight,
                $start,
            ),
            $this->describeRate(),
        ];

        if ($weight < round($start * (1 - Rules::WEIGHT_RANGE), 6)) {
            return $rate <= 0
                ? $this->raise(Rules::FIXED_CHANGE, $reasons)
                : $this->keep([...$reasons, 'Your weight is on its way back.']);
        }

        if ($weight > round($start * (1 + Rules::WEIGHT_RANGE), 6)) {
            return $rate >= 0
                ? $this->lower(Rules::FIXED_CHANGE, $reasons)
                : $this->keep([...$reasons, 'Your weight is on its way back.']);
        }

        $reasons[] = 'Your weight is on track.';

        return $this->lacksProgress()
            ? new CheckInOutcome(CheckInResult::ReviewTraining, [...$reasons, ...$this->progressReasons()])
            : $this->keep($reasons);
    }

    /**
     * Whether a recomp has gone on long enough without the waist or any key lift improving.
     */
    private function lacksProgress(): bool
    {
        $waistImproved = $this->figures->waistChangeCm !== null
            && round($this->figures->waistChangeCm, 6) <= -Rules::WAIST_PROGRESS_CM;

        return $this->figures->goal === GoalType::Recomp
            && $this->figures->daysOnGoal >= Rules::PROGRESS_DAYS
            && $this->figures->liftsImproved !== true
            && ! $waistImproved;
    }

    /**
     * What a recomp without progress can do, or what to log when there is nothing to compare.
     *
     * @return list<string>
     */
    private function progressReasons(): array
    {
        $lifts = $this->figures->liftsImproved;
        $waist = $this->figures->waistChangeCm;

        return array_values(array_filter([
            $lifts === false ? 'None of your key lifts was more than 1% better in the last two weeks than in the two weeks before.' : null,
            $waist !== null ? 'Your waist isn\'t at least 1 cm smaller than two weeks earlier.' : null,
            $lifts !== null || $waist !== null ? 'Your calories stay the same. Review your training, or choose another goal.' : null,
            $lifts === null ? 'Log your key lifts every two weeks or more often, so that they can be compared. You choose them on the Lifts screen.' : null,
            $waist === null ? 'Log your waist every two weeks or more often, so that it can be compared.' : null,
        ]));
    }

    /**
     * The daily calories that would close the gap between the rate and its aim, within limits.
     */
    private function changeFor(float $aim): int
    {
        $kgPerWeek = abs($aim - $this->weeklyRate) / 100 * $this->body->weightKg;
        $calories = $kgPerWeek * Rules::KCAL_PER_KG / 7;
        $stepped = (int) round(round($calories, 6) / Rules::CHANGE_STEP) * Rules::CHANGE_STEP;

        return min(max($stepped, Rules::SMALLEST_CHANGE), Rules::LARGEST_CHANGE);
    }

    /**
     * @param  list<string>  $reasons
     */
    private function raise(int $change, array $reasons): CheckInOutcome
    {
        return $this->suggest(CheckInResult::Raise, $this->figures->target->calories() + $change, $reasons);
    }

    /**
     * @param  list<string>  $reasons
     */
    private function lower(int $change, array $reasons): CheckInOutcome
    {
        if ($this->body->isUnderweight()) {
            return $this->keep([
                ...$reasons,
                'That would call for fewer calories, but your average weight gives a BMI below 18.5, so eating less isn\'t safe.',
            ]);
        }

        $current = $this->figures->target->calories();
        $isCut = $this->figures->goal === GoalType::Cut;
        $lowest = $this->body->lowestCalories($this->figures->goal);

        if ($current <= $lowest + Rules::FLOOR_MARGIN) {
            return new CheckInOutcome(CheckInResult::AtFloor, [
                ...$reasons,
                // The coach reads this. Saying whether the floor or the cut limit decided would hint at the formula version.
                sprintf(
                    'That would call for fewer calories, but your target is already at the lowest Prep Log sets%s, %s kcal.',
                    $isCut ? ' for a cut, or below it' : '',
                    number_format($lowest),
                ),
                ...$isCut
                    ? ['You can accept a slower rate and keep this target, or move to maintenance on the Goal screen.']
                    : [],
            ]);
        }

        return $this->suggest(CheckInResult::Lower, max($current - $change, $lowest), $reasons);
    }

    /**
     * @param  list<string>  $reasons
     */
    private function keep(array $reasons): CheckInOutcome
    {
        return new CheckInOutcome(CheckInResult::Keep, $reasons);
    }

    /**
     * @param  list<string>  $reasons
     */
    private function suggest(CheckInResult $result, int $calories, array $reasons): CheckInOutcome
    {
        $current = $this->figures->target;

        return new CheckInOutcome($result, $reasons, Macros::fit(
            calories: max($calories, $this->body->calorieFloor()),
            protein: $current->protein,
            fat: $current->fat,
            referenceWeightKg: $this->body->referenceWeightKg(),
        ));
    }

    private function describeRate(): string
    {
        $percent = round(abs($this->weeklyRate), 2);

        return $percent === 0.0
            ? 'Your average weight is steady.'
            : sprintf('Your average weight is %s by %s%% a week.', $this->weeklyRate < 0 ? 'falling' : 'rising', $percent);
    }

    private function describeAim(): string
    {
        return match ($this->figures->goal) {
            GoalType::Cut => 'A cut aims to lose 0.5% to 1% a week.',
            GoalType::Bulk => 'A bulk aims to gain 0.25% to 0.5% a week.',
            GoalType::Strength => 'A strength goal aims to gain up to 0.25% a week.',
            GoalType::Recomp, GoalType::Maintenance => 'This goal aims to hold your weight.',
        };
    }
}

<?php

namespace App\Guidance;

use Carbon\CarbonImmutable;

/**
 * One plain sentence for each chart on Trends. They say what the logs show, never whether that is good or bad.
 */
final class TrendSentences
{
    private const array NUMBERS = [
        1 => 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten',
    ];

    /**
     * How the 7-day average changed between the first and the last weigh-in, and over how long. It uses the averages
     * as the chart and its table show them.
     *
     * @param  list<array{date: string, average: float, ...}>  $points  oldest first
     */
    public static function weight(array $points): ?string
    {
        if ($points === []) {
            return null;
        }

        $first = $points[0];
        $last = $points[count($points) - 1];
        $days = CarbonImmutable::parse($first['date'])->diffInDays(CarbonImmutable::parse($last['date']));

        // Averages less than a week apart share weigh-ins.
        if ($days < 7) {
            return 'Keep weighing in for a week to see a change';
        }

        $span = self::span($days);
        $change = round($last['average'] - $first['average'], 1);

        return $change === 0.0
            ? sprintf('Steady at %.1f kg over %s', $last['average'], $span)
            : sprintf('%s %.1f kg in %s', $change < 0 ? 'Down' : 'Up', abs($change), $span);
    }

    /**
     * What was eaten on a day of last week on average. Days without food don't count, so it says when there were any.
     */
    public static function intake(?int $average, string $unit, int $daysWithFood): string
    {
        if ($average === null) {
            return 'No food logged last week';
        }

        $sentence = sprintf('%s %s a day last week', number_format($average), $unit);

        return $daysWithFood === 7
            ? $sentence
            : sprintf('%s, on %d %s logged', $sentence, $daysWithFood, $daysWithFood === 1 ? 'day' : 'days');
    }

    /**
     * How the best e1RM changed over the four weeks up to the last one, or since the one before after a longer break.
     * It uses the values as the chart and its table show them.
     *
     * @param  list<array{date: string, e1rm: float}>  $points  oldest first
     */
    public static function strength(string $exercise, array $points): ?string
    {
        $last = array_pop($points);

        if ($last === null) {
            return null;
        }

        if ($points === []) {
            return sprintf('%s starts at %.1f kg', $exercise, $last['e1rm']);
        }

        $lastDate = CarbonImmutable::parse($last['date']);
        $from = $lastDate->subWeeks(4)->toDateString();
        $first = array_find($points, fn (array $point): bool => $point['date'] >= $from) ?? $points[count($points) - 1];
        $change = round($last['e1rm'] - $first['e1rm'], 1);

        return abs($change) <= round($first['e1rm'] * Rules::LIFT_CHANGE, 6)
            ? sprintf('%s is holding at %.1f kg', $exercise, $last['e1rm'])
            : sprintf(
                '%s is %s %.1f kg in %s, to %.1f kg',
                $exercise,
                $change < 0 ? 'down' : 'up',
                abs($change),
                self::span(CarbonImmutable::parse($first['date'])->diffInDays($lastDate)),
                $last['e1rm'],
            );
    }

    /**
     * Such as "three days", "four weeks" or "12 weeks".
     */
    private static function span(float $days): string
    {
        [$count, $unit] = $days < 7 ? [(int) $days, 'day'] : [(int) round($days / 7), 'week'];

        return (self::NUMBERS[$count] ?? $count).' '.$unit.($count === 1 ? '' : 's');
    }
}

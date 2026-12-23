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

        $weeks = (int) round($days / 7);
        $span = (self::NUMBERS[$weeks] ?? $weeks).($weeks === 1 ? ' week' : ' weeks');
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
}

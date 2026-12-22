import { DataTable } from '@/components/chart-figure';
import type { Column } from '@/components/chart-figure';
import { formatDate, formatTick, toTimestamp } from '@/lib/dates';
import { formatChange, formatWhole } from '@/lib/goals';

export type Week = {
    from: string;
    to: string;
    averageWeight: number | null;
    weeklyChange: number | null;
    averageCalories: number | null;
    averageProtein: number | null;
    /** Null when no day of the week had a target. */
    daysOnTarget: number | null;
    daysWithTarget: number;
};

/** A dash on screen, words for a screen reader. */
function orMissing<Value>(
    value: Value | null,
    format: (value: Value) => string,
) {
    return value === null ? (
        <>
            <span aria-hidden>–</span>
            <span className="sr-only">Not enough logged</span>
        </>
    ) : (
        format(value)
    );
}

/** One row per week: weight and how closely the targets were followed. */
export function WeeklyTable({ weeks }: { weeks: Week[] }) {
    const columns: Column<Week>[] = [
        {
            label: 'Week',
            value: (week) =>
                `${formatTick(toTimestamp(week.from))} to ${formatDate(week.to)}`,
        },
        {
            label: 'Average weight',
            numeric: true,
            value: (week) =>
                orMissing(week.averageWeight, (kg) => `${kg.toFixed(1)} kg`),
        },
        {
            label: 'Change',
            numeric: true,
            value: (week) => orMissing(week.weeklyChange, formatChange),
        },
        {
            label: 'Calories a day',
            numeric: true,
            value: (week) => orMissing(week.averageCalories, formatWhole),
        },
        {
            label: 'Protein a day',
            numeric: true,
            value: (week) =>
                orMissing(week.averageProtein, (grams) => `${grams} g`),
        },
    ];

    const hasTarget = weeks.some((week) => week.daysOnTarget !== null);

    if (hasTarget) {
        columns.push({
            label: 'Days on target',
            numeric: true,
            value: (week) =>
                week.daysOnTarget === null
                    ? 'No target'
                    : `${week.daysOnTarget} of ${week.daysWithTarget}`,
        });
    }

    return (
        <section className="grid min-w-0 gap-3">
            <div>
                <h3 className="font-medium">Week by week</h3>
                <p className="text-sm text-muted-foreground">
                    Weeks end yesterday. Average weight needs 3 weigh-ins a
                    week.
                    {hasTarget &&
                        ' A day is on target within 10% of its calories and with at least 90% of its protein.'}
                </p>
            </div>
            <DataTable
                caption="Week by week, newest first"
                rows={weeks}
                rowKey={(week) => week.to}
                columns={columns}
            />
        </section>
    );
}

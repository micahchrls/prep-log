import {
    ChartFigure,
    DataTable,
    DotMark,
    LineMark,
} from '@/components/chart-figure';
import type { Column } from '@/components/chart-figure';
import { DotsAndLineChart } from '@/components/dots-and-line-chart';
import { formatDate } from '@/lib/dates';
import { formatFigure } from '@/lib/goals';

/** A day with food, and its target if it had one. */
export type IntakeDay = {
    date: string;
    calories: number;
    protein: number;
    targetCalories: number | null;
    targetProtein: number | null;
};

const measures = {
    calories: { title: 'Calories (kcal)', unit: 'kcal' },
    protein: { title: 'Protein (g)', unit: 'g' },
} as const;

/** Calories or protein eaten each day as dots, with that day's target as a line. */
export function IntakeTrend({
    measure,
    summary,
    days,
}: {
    measure: keyof typeof measures;
    /** Last week's average, in a sentence. */
    summary: string;
    days: IntakeDay[];
}) {
    const { title, unit } = measures[measure];
    const rows = days.map((day) => ({
        date: day.date,
        dot: day[measure],
        line: measure === 'calories' ? day.targetCalories : day.targetProtein,
    }));
    const hasTarget = rows.some((row) => row.line !== null);
    const columns: Column<(typeof rows)[number]>[] = [
        { label: 'Date', value: (row) => formatDate(row.date) },
        {
            label: 'Eaten',
            numeric: true,
            value: (row) => formatFigure(row.dot),
        },
    ];

    if (hasTarget) {
        columns.push({
            label: 'Target',
            numeric: true,
            value: (row) =>
                row.line === null ? 'None' : formatFigure(row.line),
        });
    }

    return (
        <ChartFigure
            title={title}
            summary={summary}
            tableLabel={`Show daily ${measure}`}
            legend={
                hasTarget
                    ? [
                          {
                              label: 'Eaten',
                              mark: (
                                  <DotMark className="bg-muted-foreground/70" />
                              ),
                          },
                          {
                              label: 'Target',
                              mark: (
                                  <LineMark className="h-0 rounded-none border-t-2 border-dashed border-chart-2" />
                              ),
                          },
                      ]
                    : []
            }
            chart={
                <DotsAndLineChart
                    points={rows}
                    dotName="Eaten"
                    lineName={hasTarget ? 'Target' : undefined}
                    formatDot={(value) => `${formatFigure(value)} ${unit}`}
                    formatLine={(value) => `${formatFigure(value)} ${unit}`}
                    lineColor="var(--chart-2)"
                    stepped
                    domain={[() => 0, (max) => Math.ceil(max * 1.05)]}
                />
            }
            table={
                <DataTable
                    caption={`${title} by day, newest first`}
                    rows={rows.toReversed()}
                    rowKey={(row) => row.date}
                    columns={columns}
                />
            }
        />
    );
}

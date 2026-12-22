import { ChartFigure, DataTable } from '@/components/chart-figure';
import { DotsAndLineChart } from '@/components/dots-and-line-chart';
import { siteNames } from '@/components/measurement-form';
import type { Site } from '@/components/measurement-form';
import { formatDate } from '@/lib/dates';

export type Trend = {
    site: Site;
    latest: number;
    /** Null until there are two values to compare. */
    change: number | null;
    points: { date: string; cm: number }[];
};

const signed = new Intl.NumberFormat('en-GB', {
    maximumFractionDigits: 1,
    signDisplay: 'exceptZero',
});

/** One measurement: its latest value, its change since the first, and every value over time. */
export function MeasurementTrend({ trend }: { trend: Trend }) {
    const name = siteNames[trend.site];

    return (
        <section className="grid min-w-0 gap-3">
            <div>
                <h3 className="font-medium">{name}</h3>
                <p className="tabular-nums">
                    <span className="font-semibold">{trend.latest} cm</span>
                    <span className="text-sm text-muted-foreground">
                        {trend.change === null
                            ? ', your first record'
                            : `, ${trend.change === 0 ? 'no change' : `${signed.format(trend.change)} cm`} since ${formatDate(trend.points[0].date)}`}
                    </span>
                </p>
            </div>
            <ChartFigure
                title={`${name} over time (cm)`}
                chart={
                    <DotsAndLineChart
                        points={trend.points.map((point) => ({
                            date: point.date,
                            dot: point.cm,
                        }))}
                        joinDots
                        dotName={name}
                        formatDot={(cm) => `${cm} cm`}
                        lineColor="var(--chart-1)"
                        domain={[
                            (min) => Math.floor(min - 1),
                            (max) => Math.ceil(max + 1),
                        ]}
                    />
                }
                table={
                    <DataTable
                        caption={`${name} by date, newest first`}
                        rows={trend.points.toReversed()}
                        rowKey={(point) => point.date}
                        columns={[
                            {
                                label: 'Date',
                                value: (point) => formatDate(point.date),
                            },
                            {
                                label: `${name} (cm)`,
                                numeric: true,
                                value: (point) => point.cm,
                            },
                        ]}
                    />
                }
            />
        </section>
    );
}

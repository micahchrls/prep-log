import { Head } from '@inertiajs/react';
import {
    ChartFigure,
    DataTable,
    DotMark,
    LineMark,
} from '@/components/chart-figure';
import Heading from '@/components/heading';
import { IntakeTrend } from '@/components/intake-trend';
import type { IntakeDay } from '@/components/intake-trend';
import { RangePicker } from '@/components/range-picker';
import type { Range } from '@/components/range-picker';
import { RowActions } from '@/components/row-actions';
import { WeeklyTable } from '@/components/weekly-table';
import type { Week } from '@/components/weekly-table';
import { WeighInForm } from '@/components/weigh-in-form';
import { WeightChart } from '@/components/weight-chart';
import type { WeightPoint } from '@/components/weight-chart';
import { formatDate } from '@/lib/dates';
import { trends } from '@/routes';
import { destroy } from '@/routes/weigh-ins';

type Props = {
    today: string;
    range: Range;
    weightTrend: { points: WeightPoint[] };
    intake: { days: IntakeDay[] };
    weeks: Week[];
};

export default function Trends({
    today,
    range,
    weightTrend,
    intake,
    weeks,
}: Props) {
    return (
        <>
            <Head title="Trends" />
            <div className="grid max-w-4xl gap-8 p-4 md:p-6">
                <div className="grid gap-4">
                    <Heading title="Trends" variant="small" />
                    <RangePicker current={range} />
                </div>

                {weightTrend.points.length === 0 ? (
                    <section className="grid gap-1">
                        <h3 className="font-medium">Weight</h3>
                        <p className="text-sm text-muted-foreground">
                            No weigh-ins in this range. Log your weight on Today
                            to see its trend here.
                        </p>
                    </section>
                ) : (
                    <WeightTrend today={today} points={weightTrend.points} />
                )}

                {intake.days.length === 0 ? (
                    <section className="grid gap-1">
                        <h3 className="font-medium">Calories and protein</h3>
                        <p className="text-sm text-muted-foreground">
                            No food in this range. Log food on Today to see it
                            here.
                        </p>
                    </section>
                ) : (
                    <>
                        <IntakeTrend measure="calories" days={intake.days} />
                        <IntakeTrend measure="protein" days={intake.days} />
                    </>
                )}

                {weeks.length > 0 && <WeeklyTable weeks={weeks} />}
            </div>
        </>
    );
}

function WeightTrend({
    today,
    points,
}: {
    today: string;
    points: WeightPoint[];
}) {
    return (
        <ChartFigure
            title="Weight (kg)"
            legend={[
                {
                    label: 'Weigh-in',
                    mark: <DotMark className="bg-muted-foreground/55" />,
                },
                {
                    label: '7-day average',
                    mark: <LineMark className="bg-chart-1" />,
                },
            ]}
            chart={<WeightChart points={points} />}
            table={
                <DataTable
                    caption="Weigh-ins and 7-day average, newest first"
                    rows={points.toReversed()}
                    rowKey={(point) => point.id}
                    columns={[
                        {
                            label: 'Date',
                            value: (point) => formatDate(point.date),
                        },
                        {
                            label: 'Weight',
                            numeric: true,
                            value: (point) => point.weightKg,
                        },
                        {
                            label: '7-day average',
                            numeric: true,
                            value: (point) => point.average.toFixed(1),
                        },
                        {
                            label: 'Actions',
                            numeric: true,
                            hideLabel: true,
                            value: (point) => (
                                <RowActions
                                    name={`weigh-in on ${formatDate(point.date)}`}
                                    deleteUrl={destroy.url(point.id)}
                                    editForm={(close) => (
                                        <WeighInForm
                                            today={today}
                                            weighIn={point}
                                            onSaved={close}
                                        />
                                    )}
                                />
                            ),
                        },
                    ]}
                />
            }
        />
    );
}

Trends.layout = {
    breadcrumbs: [{ title: 'Trends', href: trends() }],
};

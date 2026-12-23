import { Head } from '@inertiajs/react';
import {
    ChartFigure,
    DataTable,
    DotMark,
    LineMark,
} from '@/components/chart-figure';
import { IntakeTrend } from '@/components/intake-trend';
import type { IntakeDay } from '@/components/intake-trend';
import { Panel } from '@/components/panel';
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
    weightTrend: { summary: string | null; points: WeightPoint[] };
    intake: {
        caloriesSummary: string;
        proteinSummary: string;
        days: IntakeDay[];
    };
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
            <div className="grid max-w-6xl gap-3 p-4 md:gap-5 md:p-6">
                <div className="grid gap-3">
                    <h2 className="text-2xl font-bold">Trends</h2>
                    <RangePicker current={range} />
                </div>

                {weightTrend.points.length === 0 ? (
                    <Panel className="gap-1">
                        <h3 className="font-semibold">Weight</h3>
                        <p className="text-sm text-muted-foreground">
                            No weigh-ins in this range. Log your weight on Today
                            to see its trend here.
                        </p>
                    </Panel>
                ) : (
                    <Panel>
                        <WeightTrend
                            today={today}
                            summary={weightTrend.summary}
                            points={weightTrend.points}
                        />
                    </Panel>
                )}

                {intake.days.length === 0 ? (
                    <Panel className="gap-1">
                        <h3 className="font-semibold">Calories and protein</h3>
                        <p className="text-sm text-muted-foreground">
                            No food in this range. Log food on Today to see it
                            here.
                        </p>
                    </Panel>
                ) : (
                    <div className="grid gap-3 md:gap-5 lg:grid-cols-2">
                        <Panel>
                            <IntakeTrend
                                measure="calories"
                                summary={intake.caloriesSummary}
                                days={intake.days}
                            />
                        </Panel>
                        <Panel>
                            <IntakeTrend
                                measure="protein"
                                summary={intake.proteinSummary}
                                days={intake.days}
                            />
                        </Panel>
                    </div>
                )}

                {weeks.length > 0 && <WeeklyTable weeks={weeks} />}
            </div>
        </>
    );
}

function WeightTrend({
    today,
    summary,
    points,
}: {
    today: string;
    summary: string | null;
    points: WeightPoint[];
}) {
    return (
        <ChartFigure
            title="Weight (kg)"
            summary={summary}
            tableLabel="Show and edit weigh-ins"
            legend={[
                {
                    label: 'Weigh-in',
                    mark: <DotMark className="bg-muted-foreground/70" />,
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

import { DataTable } from '@/components/chart-figure';
import { Folded } from '@/components/folded';
import { FormSheet } from '@/components/form-sheet';
import { Panel } from '@/components/panel';
import { Button } from '@/components/ui/button';
import { WeighInForm } from '@/components/weigh-in-form';
import { WeightChart } from '@/components/weight-chart';
import type { WeightPoint } from '@/components/weight-chart';
import { formatDate } from '@/lib/dates';

export type Weight = {
    average: number | null;
    weeklyRate: number | null;
    /** The weekly rate next to what the goal aims for. Null with too few weigh-ins. */
    pace: string | null;
    /** The last four weeks. */
    points: WeightPoint[];
};

export function WeightCard({
    today,
    weightToday,
    weight,
}: {
    today: string;
    weightToday: number | null;
    weight: Weight;
}) {
    return (
        <Panel aria-labelledby="weight-heading">
            <div className="flex items-start justify-between gap-3">
                <div className="tabular-nums">
                    <h3
                        id="weight-heading"
                        className="text-sm text-muted-foreground"
                    >
                        Weight, 7-day average
                    </h3>
                    {weight.average === null ? (
                        <p className="font-medium">No weigh-ins this week</p>
                    ) : (
                        <p className="text-2xl font-bold">
                            {weight.average.toFixed(1)} kg
                        </p>
                    )}
                </div>
                <FormSheet
                    title={
                        weightToday === null
                            ? 'Log weight'
                            : 'Edit today’s weight'
                    }
                    trigger={
                        weightToday === null ? (
                            <Button variant="outline">Log weight</Button>
                        ) : (
                            <Button
                                variant="outline"
                                aria-label={`${weightToday} kg today, edit`}
                            >
                                {weightToday} kg today
                            </Button>
                        )
                    }
                >
                    {(close) => (
                        <>
                            <p className="text-sm text-muted-foreground">
                                Aim for 5 to 7 weigh-ins a week, so that one odd
                                day counts for less.
                            </p>
                            <WeighInForm
                                today={today}
                                weightToday={weightToday}
                                onSaved={close}
                            />
                        </>
                    )}
                </FormSheet>
            </div>

            {weight.points.length > 0 && (
                <div aria-hidden className="h-32 min-w-0 text-xs md:h-44">
                    <WeightChart points={weight.points} />
                </div>
            )}

            <p className="text-sm">
                {weight.average === null && 'Log your weight. '}
                {weight.pace ??
                    'To see how fast it changes, weigh in at least 3 days a week for two weeks.'}
            </p>

            {weight.points.length > 0 && (
                <Folded label="Show these weigh-ins as a table">
                    <DataTable
                        caption="Weigh-ins and 7-day average, last four weeks, newest first"
                        rows={weight.points.toReversed()}
                        rowKey={(point) => point.id}
                        columns={[
                            {
                                label: 'Date',
                                value: (point) => formatDate(point.date),
                            },
                            {
                                label: 'Weight (kg)',
                                numeric: true,
                                value: (point) => point.weightKg,
                            },
                            {
                                label: '7-day average (kg)',
                                numeric: true,
                                value: (point) => point.average.toFixed(1),
                            },
                        ]}
                    />
                </Folded>
            )}
        </Panel>
    );
}

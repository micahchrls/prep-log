import { ChartFigure, DataTable } from '@/components/chart-figure';
import { DotsAndLineChart } from '@/components/dots-and-line-chart';
import { NativeSelect } from '@/components/native-select';
import { Panel } from '@/components/panel';
import { ExerciseOptions } from '@/components/set-form';
import type { Exercise } from '@/components/set-form';
import { Label } from '@/components/ui/label';
import { formatDate } from '@/lib/dates';

export type Strength = {
    exerciseId: number;
    /** How the best e1RM changed lately, in a sentence. */
    summary: string | null;
    points: { date: string; e1rm: number }[];
};

/** The best e1RM of each date for one exercise. */
export function StrengthTrend({
    strength,
    exercises,
    keyLiftIds,
    onExerciseChange,
}: {
    strength: Strength | null;
    /** Only those with sets. */
    exercises: Exercise[];
    keyLiftIds: number[];
    onExerciseChange: (id: string) => void;
}) {
    const exercise = exercises.find(({ id }) => id === strength?.exerciseId);

    return (
        <Panel>
            <div>
                <h3 className="font-semibold">Strength</h3>
                <p className="text-sm text-muted-foreground">
                    e1RM is the heaviest single rep a set suggests you could
                    lift. Sets of up to 12 reps count.
                </p>
            </div>
            {!strength || !exercise ? (
                <p className="text-sm text-muted-foreground">
                    Add a set to see its trend here.
                </p>
            ) : (
                <>
                    <div>
                        <Label htmlFor="strength-exercise" className="sr-only">
                            Exercise to chart
                        </Label>
                        <NativeSelect
                            id="strength-exercise"
                            value={strength.exerciseId}
                            onChange={(event) =>
                                onExerciseChange(event.target.value)
                            }
                        >
                            <ExerciseOptions
                                exercises={exercises}
                                keyLiftIds={keyLiftIds}
                            />
                        </NativeSelect>
                    </div>
                    {strength.points.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            {exercise.isBodyweight
                                ? 'Nothing to chart yet. It needs a set of up to 12 reps, and a weigh-in on or before its date.'
                                : 'Nothing to chart yet. It needs a set of up to 12 reps.'}
                        </p>
                    ) : (
                        <ChartFigure
                            title={`${exercise.name}, best e1RM (kg)`}
                            summary={strength.summary}
                            tableLabel="Show best e1RM by date"
                            chart={
                                <DotsAndLineChart
                                    points={strength.points.map((point) => ({
                                        date: point.date,
                                        dot: point.e1rm,
                                    }))}
                                    joinDots
                                    dotName="Best e1RM"
                                    formatDot={(kg) => `${kg.toFixed(1)} kg`}
                                    lineColor="var(--chart-1)"
                                    domain={[
                                        (min) => Math.floor(min * 0.98),
                                        (max) => Math.ceil(max * 1.02),
                                    ]}
                                />
                            }
                            table={
                                <DataTable
                                    caption={`Best e1RM for ${exercise.name} by date, newest first`}
                                    rows={strength.points.toReversed()}
                                    rowKey={(point) => point.date}
                                    columns={[
                                        {
                                            label: 'Date',
                                            value: (point) =>
                                                formatDate(point.date),
                                        },
                                        {
                                            label: 'Best e1RM (kg)',
                                            numeric: true,
                                            value: (point) =>
                                                point.e1rm.toFixed(1),
                                        },
                                    ]}
                                />
                            }
                        />
                    )}
                    {exercise.isBodyweight && (
                        <p className="text-sm text-muted-foreground">
                            Includes your 7-day average body weight.
                        </p>
                    )}
                </>
            )}
        </Panel>
    );
}

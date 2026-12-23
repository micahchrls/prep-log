import { useState } from 'react';
import { Panel } from '@/components/panel';
import { RowActions } from '@/components/row-actions';
import { SetForm } from '@/components/set-form';
import type { Exercise, LastTime, LiftSet } from '@/components/set-form';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/dates';
import { destroy } from '@/routes/lift-sets';

/** One exercise: what was lifted last time, the sets of the day shown, and a form that adds to them. */
export function LiftCard({
    today,
    date,
    exercise,
    lastTime,
    sets,
    exercises,
    keyLiftIds,
}: {
    today: string;
    date: string;
    exercise: Exercise;
    lastTime: LastTime | undefined;
    /** This exercise's sets on the day shown. */
    sets: LiftSet[];
    exercises: Exercise[];
    keyLiftIds: number[];
}) {
    const [isLogging, setIsLogging] = useState(false);
    const formId = `log-${exercise.id}`;

    return (
        <Panel aria-label={exercise.name} className="gap-3">
            <div className="flex items-center justify-between gap-3">
                <div className="min-w-0">
                    <h3 className="text-lg font-semibold break-words">
                        {exercise.name}
                    </h3>
                    <p className="text-sm text-muted-foreground tabular-nums">
                        {lastTime
                            ? `Last time, ${formatDate(lastTime.date)}: ${lastTime.summary}`
                            : date === today
                              ? 'No sets before today.'
                              : `No sets before ${formatDate(date)}.`}
                    </p>
                </div>
                <Button
                    variant="outline"
                    aria-label={
                        isLogging
                            ? `Close the ${exercise.name} form`
                            : `Log ${exercise.name}`
                    }
                    aria-expanded={isLogging}
                    aria-controls={formId}
                    onClick={() => setIsLogging(!isLogging)}
                >
                    {isLogging ? 'Close' : 'Log'}
                </Button>
            </div>

            {sets.length > 0 && (
                <ol
                    aria-label={
                        date === today
                            ? 'Sets today'
                            : `Sets on ${formatDate(date)}`
                    }
                    className="divide-y border-t"
                >
                    {sets.map((set, index) => (
                        <li
                            key={set.id}
                            className="flex items-center gap-2 py-1 text-sm tabular-nums"
                        >
                            <span className="min-w-0 flex-1">
                                {describeSet(set, exercise)}
                            </span>
                            <RowActions
                                name={`${exercise.name} set ${index + 1}`}
                                deleteUrl={destroy.url(set.id)}
                                editForm={(close) => (
                                    <SetForm
                                        today={today}
                                        date={date}
                                        exercises={exercises}
                                        keyLiftIds={keyLiftIds}
                                        set={set}
                                        onSaved={close}
                                    />
                                )}
                            />
                        </li>
                    ))}
                </ol>
            )}

            <div id={formId} className="empty:hidden">
                {isLogging && (
                    <SetForm
                        // Another day has another last time to start from.
                        key={date}
                        today={today}
                        date={date}
                        exercises={exercises}
                        keyLiftIds={keyLiftIds}
                        exercise={exercise}
                        lastTimes={lastTime ? [lastTime] : []}
                    />
                )}
            </div>
        </Panel>
    );
}

/** 82.5 kg × 5 at RPE 8.5, or body weight + 10 kg × 6 */
function describeSet(set: LiftSet, exercise: Exercise): string {
    const added = `${set.weightKg} kg`;
    let load = added;

    if (exercise.isBodyweight) {
        load = set.weightKg === 0 ? 'Body weight' : `Body weight + ${added}`;
    }

    return `${load} × ${set.reps}${set.rpe === null ? '' : ` at RPE ${set.rpe}`}`;
}

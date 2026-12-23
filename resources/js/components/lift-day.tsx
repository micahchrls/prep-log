import { AddExercise } from '@/components/add-exercise';
import { RowActions } from '@/components/row-actions';
import { SetForm } from '@/components/set-form';
import type { Exercise, LiftSet } from '@/components/set-form';
import { TurnOnCoach } from '@/components/turn-on-coach';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { WorkoutDraft } from '@/components/workout-draft';
import { formatDate } from '@/lib/dates';
import type { CoachAccess } from '@/pages/coach';
import { destroy } from '@/routes/lift-sets';

/** One day's sets by exercise, and a form that adds to them. */
export function LiftDay({
    today,
    date,
    sets,
    exercises,
    keyLiftIds,
    coachAccess,
    onDateChange,
}: {
    today: string;
    date: string;
    sets: LiftSet[];
    exercises: Exercise[];
    keyLiftIds: number[];
    coachAccess: CoachAccess;
    onDateChange: (date: string) => void;
}) {
    const performed = [...new Set(sets.map((set) => set.exerciseId))].flatMap(
        (id) => exercises.find((exercise) => exercise.id === id) ?? [],
    );

    return (
        <section className="grid gap-4">
            <div className="flex items-center justify-between gap-3">
                <h3 className="font-medium">Sets</h3>
                <div>
                    <Label htmlFor="lift-day" className="sr-only">
                        Day to show
                    </Label>
                    <Input
                        id="lift-day"
                        type="date"
                        max={today}
                        defaultValue={date}
                        onChange={(event) => {
                            const chosen = event.target.value;

                            // Typing a year passes through dates such as 0002-03-10.
                            if (chosen >= '1900-01-01' && chosen <= today) {
                                onDateChange(chosen);
                            }
                        }}
                    />
                </div>
            </div>

            {performed.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    No sets logged{' '}
                    {date === today ? 'today' : `on ${formatDate(date)}`}.
                </p>
            )}
            {performed.map((exercise) => (
                <div key={exercise.id} className="grid gap-1">
                    <h4 className="text-sm font-medium">{exercise.name}</h4>
                    <ol className="divide-y rounded-md border bg-card">
                        {sets
                            .filter((set) => set.exerciseId === exercise.id)
                            .map((set, index) => (
                                <li
                                    key={set.id}
                                    className="flex items-center gap-2 py-1 pr-1 pl-3 text-sm tabular-nums"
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
                </div>
            ))}

            {coachAccess === 'ready' && (
                <WorkoutDraft
                    today={today}
                    date={date}
                    exercises={exercises}
                    keyLiftIds={keyLiftIds}
                />
            )}
            {coachAccess === 'needs_consent' && (
                <TurnOnCoach offer="You can also describe your workout and let the coach turn it into sets." />
            )}

            <div className="grid gap-3">
                <div className="flex items-center justify-between gap-3">
                    <h4 className="text-sm font-medium">
                        Add sets{' '}
                        {date === today
                            ? 'for today'
                            : `for ${formatDate(date)}`}
                    </h4>
                    <AddExercise />
                </div>
                <SetForm
                    today={today}
                    date={date}
                    exercises={exercises}
                    keyLiftIds={keyLiftIds}
                />
            </div>
        </section>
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

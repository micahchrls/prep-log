import { Head, router } from '@inertiajs/react';
import { AddExercise } from '@/components/add-exercise';
import { DayPicker } from '@/components/day-picker';
import { FormSheet } from '@/components/form-sheet';
import { KeyLifts } from '@/components/key-lifts';
import { LiftCard } from '@/components/lift-card';
import { Panel } from '@/components/panel';
import { PastDayNote } from '@/components/past-day-note';
import { SetForm } from '@/components/set-form';
import type { Exercise, LastTime, LiftSet } from '@/components/set-form';
import { StrengthTrend } from '@/components/strength-trend';
import type { Strength } from '@/components/strength-trend';
import { TurnOnCoach } from '@/components/turn-on-coach';
import { Button } from '@/components/ui/button';
import { WorkoutDraft } from '@/components/workout-draft';
import { formatDate, formatDay } from '@/lib/dates';
import type { CoachAccess } from '@/pages/coach';
import { lifts } from '@/routes';

type Props = {
    today: string;
    date: string;
    coachAccess: CoachAccess;
    sets: LiftSet[];
    /** For each exercise, its latest day before the one shown. */
    lastTimes: LastTime[];
    exercises: Exercise[];
    muscleGroups: { value: string; label: string }[];
    keyLiftIds: number[];
    maxKeyLifts: number;
    loggedExerciseIds: number[];
    strength: Strength | null;
};

export default function Lifts({
    today,
    date,
    coachAccess,
    sets,
    lastTimes,
    exercises,
    muscleGroups,
    keyLiftIds,
    maxKeyLifts,
    loggedExerciseIds,
    strength,
}: Props) {
    const isToday = date === today;
    /** The address for a change of day or charted exercise that keeps the other. */
    const urlFor = (choice: { date?: string; exercise?: string }) =>
        lifts.url({
            query: { date, exercise: strength?.exerciseId, ...choice },
        });
    const show = (choice: { date?: string; exercise?: string }) =>
        router.get(
            urlFor(choice),
            {},
            // Keeps focus while a date is typed digit by digit.
            { preserveScroll: true, preserveState: true },
        );

    // Key lifts first, then anything else done on this day.
    const shown = [
        ...new Set([...keyLiftIds, ...sets.map((set) => set.exerciseId)]),
    ].flatMap((id) => exercises.find((exercise) => exercise.id === id) ?? []);

    return (
        <>
            <Head title="Lifts" />
            <div className="grid max-w-6xl gap-3 p-4 md:gap-5 md:p-6">
                <header className="flex items-center justify-between gap-3">
                    <div>
                        <h2 className="text-2xl font-bold">Lifts</h2>
                        <p className="text-sm text-muted-foreground">
                            {formatDay(date)}
                        </p>
                    </div>
                    <DayPicker
                        id="lift-day"
                        today={today}
                        date={date}
                        onChange={(chosen) => show({ date: chosen })}
                    />
                </header>
                {!isToday && <PastDayNote todayUrl={urlFor({ date: today })} />}

                <div className="grid items-start gap-3 md:gap-5 lg:grid-cols-2">
                    <div className="grid min-w-0 gap-3 md:gap-5">
                        {keyLiftIds.length === 0 && (
                            <Panel className="gap-3">
                                <div>
                                    <h3 className="font-semibold">
                                        No key lifts yet
                                    </h3>
                                    <p className="text-sm text-muted-foreground">
                                        Choose up to {maxKeyLifts} exercises
                                        that matter most to you. Each gets a
                                        card here with what you lifted last
                                        time, and your strength is judged by
                                        them.
                                    </p>
                                </div>
                                <Button asChild variant="outline">
                                    <a href="#key-lift">Choose key lifts</a>
                                </Button>
                            </Panel>
                        )}
                        {shown.map((exercise) => (
                            <LiftCard
                                key={exercise.id}
                                today={today}
                                date={date}
                                exercise={exercise}
                                lastTime={lastTimes.find(
                                    ({ exerciseId }) =>
                                        exerciseId === exercise.id,
                                )}
                                sets={sets.filter(
                                    ({ exerciseId }) =>
                                        exerciseId === exercise.id,
                                )}
                                exercises={exercises}
                                keyLiftIds={keyLiftIds}
                            />
                        ))}
                        <FormSheet
                            title={
                                isToday
                                    ? 'Add sets'
                                    : `Add sets for ${formatDate(date)}`
                            }
                            trigger={
                                <Button variant="outline" size="lg">
                                    Choose another exercise
                                </Button>
                            }
                        >
                            {(close) => (
                                <>
                                    <AddExercise muscleGroups={muscleGroups} />
                                    <SetForm
                                        today={today}
                                        date={date}
                                        exercises={exercises}
                                        keyLiftIds={keyLiftIds}
                                        lastTimes={lastTimes}
                                        onSaved={close}
                                    />
                                </>
                            )}
                        </FormSheet>
                        {coachAccess === 'ready' && (
                            <Panel>
                                <WorkoutDraft
                                    today={today}
                                    date={date}
                                    exercises={exercises}
                                    keyLiftIds={keyLiftIds}
                                />
                            </Panel>
                        )}
                        {coachAccess === 'needs_consent' && (
                            <TurnOnCoach offer="You can also describe your workout and let the coach turn it into sets." />
                        )}
                    </div>
                    <div className="grid min-w-0 gap-3 md:gap-5">
                        <StrengthTrend
                            strength={strength}
                            exercises={exercises.filter(({ id }) =>
                                loggedExerciseIds.includes(id),
                            )}
                            keyLiftIds={keyLiftIds}
                            onExerciseChange={(exercise) => show({ exercise })}
                        />
                        <KeyLifts
                            exercises={exercises}
                            keyLiftIds={keyLiftIds}
                            max={maxKeyLifts}
                        />
                    </div>
                </div>
            </div>
        </>
    );
}

Lifts.layout = {
    breadcrumbs: [{ title: 'Lifts', href: lifts() }],
};

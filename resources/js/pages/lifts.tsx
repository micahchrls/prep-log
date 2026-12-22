import { Head, router } from '@inertiajs/react';
import Heading from '@/components/heading';
import { KeyLifts } from '@/components/key-lifts';
import { LiftDay } from '@/components/lift-day';
import type { Exercise, LiftSet } from '@/components/set-form';
import { StrengthTrend } from '@/components/strength-trend';
import type { Strength } from '@/components/strength-trend';
import type { CoachAccess } from '@/pages/coach';
import { lifts } from '@/routes';

type Props = {
    today: string;
    date: string;
    coachAccess: CoachAccess;
    sets: LiftSet[];
    exercises: Exercise[];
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
    exercises,
    keyLiftIds,
    maxKeyLifts,
    loggedExerciseIds,
    strength,
}: Props) {
    /** Changes the day or the charted exercise and keeps the other. */
    const show = (choice: { date?: string; exercise?: string }) =>
        router.get(
            lifts.url({
                query: {
                    date,
                    exercise: strength?.exerciseId,
                    ...choice,
                },
            }),
            {},
            // Keeps focus while a date is typed digit by digit.
            { preserveScroll: true, preserveState: true },
        );

    return (
        <>
            <Head title="Lifts" />
            <div className="grid max-w-2xl gap-8 p-4 md:p-6">
                <Heading title="Lifts" variant="small" />
                <LiftDay
                    today={today}
                    date={date}
                    sets={sets}
                    exercises={exercises}
                    keyLiftIds={keyLiftIds}
                    coachAccess={coachAccess}
                    onDateChange={(chosen) => show({ date: chosen })}
                />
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
        </>
    );
}

Lifts.layout = {
    breadcrumbs: [{ title: 'Lifts', href: lifts() }],
};

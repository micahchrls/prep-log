import { router } from '@inertiajs/react';
import { Component, lazy, Suspense, useState } from 'react';
import type { ReactNode } from 'react';
import { NativeSelect } from '@/components/native-select';
import { Panel } from '@/components/panel';
import { Skeleton } from '@/components/ui/skeleton';
import { formatDate } from '@/lib/dates';
import { update } from '@/routes/exercises';

// Its shapes are large, so only Overview loads them.
const MuscleDrawing = lazy(() => import('@/components/muscle-drawing'));

export type MuscleGroup = {
    group: string;
    label: string;
    /** In the last 7 days. */
    sets: number;
    /** Its place on the scale, from 0 for no sets to 4. */
    step: number;
    /** Of all time. Null if never. */
    lastTrained: string | null;
    exercises: { name: string; sets: number; isMain: boolean }[];
};

type OwnExercise = {
    id: number;
    name: string;
    mainGroup: string | null;
    sets: number;
};

export type Muscles = {
    /** All of them, also those without sets. */
    groups: MuscleGroup[];
    /** Those without a group first. */
    ownExercises: OwnExercise[];
};

/** What each step of the scale means, and its colour in app.css. */
const scale = [
    { label: 'None', colour: 'var(--muscle-0)' },
    { label: 'Under 5', colour: 'var(--muscle-1)' },
    { label: '5 to 9.5', colour: 'var(--muscle-2)' },
    { label: '10 to 14.5', colour: 'var(--muscle-3)' },
    { label: '15 or more', colour: 'var(--muscle-4)' },
];

/** The muscle groups trained in the last 7 days: a drawing to look at and tap, and a list with the same figures. */
export function MuscleMap({ muscles }: { muscles: Muscles }) {
    const [chosen, setChosen] = useState<string | null>(null);
    const chosenGroup = muscles.groups.find(({ group }) => group === chosen);

    return (
        <Panel>
            <div className="grid gap-1">
                <h3 className="font-semibold">Muscles trained</h3>
                <p className="text-sm text-muted-foreground">
                    Sets in the last 7 days. A set counts as 1 for the
                    exercise&apos;s main muscle group and as a half for groups
                    that help, which is a rough choice of ours.
                </p>
            </div>

            <ul className="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                {scale.map((step, index) => (
                    <li key={step.label} className="flex items-center gap-2">
                        <Swatch step={index} />
                        {step.label}
                    </li>
                ))}
            </ul>

            {/* The list has the same figures, so screen readers skip the drawing. */}
            <HideOnError>
                <div aria-hidden className="grid gap-3">
                    <Suspense fallback={<Skeleton className="h-96" />}>
                        <MuscleDrawing
                            groups={muscles.groups}
                            colours={scale.map(({ colour }) => colour)}
                            chosen={chosen}
                            onChoose={setChosen}
                        />
                    </Suspense>
                    {chosenGroup ? (
                        <div className="rounded-md border p-3 text-sm">
                            <p className="font-medium">
                                {chosenGroup.label}: {setsOf(chosenGroup.sets)}
                            </p>
                            <GroupDetails group={chosenGroup} />
                        </div>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            Tap a muscle to see its sets.
                        </p>
                    )}
                </div>
                <p className="text-sm text-muted-foreground">
                    This is a general figure, not your own shape. Drawing:{' '}
                    <a
                        href="https://github.com/vulovix/body-muscles"
                        target="_blank"
                        rel="noreferrer"
                        className="underline underline-offset-4"
                    >
                        Body Muscles
                    </a>{' '}
                    by Ivan Vulović, Apache 2.0.
                </p>
            </HideOnError>

            <ul className="divide-y text-sm">
                {muscles.groups.map((group) => (
                    <li key={group.group}>
                        <details>
                            <summary className="flex min-h-11 cursor-pointer items-center gap-3 rounded-sm outline-none focus-visible:ring-[3px] focus-visible:ring-ring">
                                <Swatch step={group.step} />
                                <span className="flex-1">{group.label}</span>
                                <span className="font-medium tabular-nums">
                                    {setsOf(group.sets)}
                                </span>
                            </summary>
                            <div className="pb-3 pl-7">
                                <GroupDetails group={group} />
                            </div>
                        </details>
                    </li>
                ))}
            </ul>

            {muscles.ownExercises.length > 0 && (
                <OwnExercises
                    exercises={muscles.ownExercises}
                    groups={muscles.groups}
                />
            )}
        </Panel>
    );
}

function setsOf(sets: number): string {
    return `${sets} ${sets === 1 ? 'set' : 'sets'}`;
}

function Swatch({ step }: { step: number }) {
    return (
        <span
            aria-hidden
            className="size-4 shrink-0 rounded-sm border border-input"
            style={{ backgroundColor: scale[step].colour }}
        />
    );
}

function GroupDetails({ group }: { group: MuscleGroup }) {
    return (
        <div className="grid gap-1 text-muted-foreground">
            <p>
                {group.lastTrained
                    ? `Last trained on ${formatDate(group.lastTrained)}.`
                    : 'Not trained yet.'}
            </p>
            {group.exercises.length > 0 && (
                <ul className="list-disc pl-5">
                    {group.exercises.map((exercise) => (
                        <li key={exercise.name}>
                            {exercise.name}: {setsOf(exercise.sets)}
                            {!exercise.isMain && ', as a helping group'}
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

/** Where a person says what their own exercises train. The map leaves out those without a group. */
function OwnExercises({
    exercises,
    groups,
}: {
    exercises: OwnExercise[];
    groups: MuscleGroup[];
}) {
    const [saving, setSaving] = useState<number | null>(null);

    return (
        <div className="grid gap-2 border-t pt-4 text-sm">
            <h4 className="font-medium">Your own exercises</h4>
            <p className="text-muted-foreground">
                Choose what each one mainly trains. The ones that aren&apos;t
                grouped are missing from the map.
            </p>
            <ul className="grid gap-3">
                {exercises.map((exercise) => (
                    <li
                        key={exercise.id}
                        className="grid items-center gap-2 sm:grid-cols-2"
                    >
                        <label
                            htmlFor={`group-of-${exercise.id}`}
                            className="min-w-0 wrap-anywhere"
                        >
                            {exercise.name}
                            <span className="text-muted-foreground">
                                , {setsOf(exercise.sets)}
                            </span>
                        </label>
                        <NativeSelect
                            id={`group-of-${exercise.id}`}
                            value={exercise.mainGroup ?? ''}
                            disabled={saving === exercise.id}
                            onChange={(event) =>
                                router.put(
                                    update.url(exercise.id),
                                    { main_group: event.target.value || null },
                                    {
                                        preserveScroll: true,
                                        onStart: () => setSaving(exercise.id),
                                        onFinish: () => setSaving(null),
                                    },
                                )
                            }
                        >
                            <option value="">Not grouped</option>
                            {groups.map(({ group, label }) => (
                                <option key={group} value={group}>
                                    {label}
                                </option>
                            ))}
                        </NativeSelect>
                    </li>
                ))}
            </ul>
        </div>
    );
}

/** Hides the drawing when its file can't load. The list does the job. */
class HideOnError extends Component<
    { children: ReactNode },
    { failed: boolean }
> {
    state = { failed: false };

    static getDerivedStateFromError() {
        return { failed: true };
    }

    render() {
        return this.state.failed ? null : this.props.children;
    }
}

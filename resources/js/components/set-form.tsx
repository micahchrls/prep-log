import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { FormField } from '@/components/form-field';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { NumberStepper } from '@/components/number-stepper';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate } from '@/lib/dates';
import { cn } from '@/lib/utils';
import { store, update } from '@/routes/lift-sets';

export type Exercise = { id: number; name: string; isBodyweight: boolean };

export type LiftSet = {
    id: number;
    date: string;
    exerciseId: number;
    weightKg: number;
    reps: number;
    rpe: number | null;
};

/** The sets of an exercise on its latest day before the one shown. */
export type LastTime = {
    exerciseId: number;
    date: string;
    /** Such as "60 kg × 8, 2 sets of 70 kg × 5". */
    summary: string;
    /** The last set, which the next one starts from. */
    weightKg: number;
    reps: number;
};

/**
 * Adds equal sets to the given day, starting from last time, or edits one set. The figures stay after adding, because the
 * next set is often nearly the same.
 */
export function SetForm({
    today,
    date,
    exercises,
    keyLiftIds,
    exercise,
    lastTimes = [],
    set,
    onSaved,
}: {
    today: string;
    date: string;
    exercises: Exercise[];
    keyLiftIds: number[];
    /** Leaves out the choice of exercise. */
    exercise?: Exercise;
    lastTimes?: LastTime[];
    set?: LiftSet;
    onSaved?: () => void;
}) {
    const action = set ? update.form(set.id) : store.form();
    const prefix = set ? 'edit-set' : exercise ? `set-${exercise.id}` : 'set';
    const [exerciseId, setExerciseId] = useState(
        String(set?.exerciseId ?? exercise?.id ?? ''),
    );
    const lastTime = lastTimes.find(
        (last) => String(last.exerciseId) === exerciseId,
    );
    const isBodyweight = exercises.some(
        ({ id, isBodyweight }) => String(id) === exerciseId && isBodyweight,
    );

    return (
        <Form
            {...action}
            options={{ preserveScroll: true }}
            onSuccess={onSaved}
            className="grid gap-3"
        >
            {({ processing, errors }) => (
                <>
                    {exercise ? (
                        <>
                            <input
                                type="hidden"
                                name="exercise_id"
                                value={exercise.id}
                            />
                            <InputError
                                message={errors.exercise_id ?? errors.date}
                                role="alert"
                            />
                        </>
                    ) : (
                        <FormField
                            id={`${prefix}-exercise`}
                            label="Exercise"
                            error={
                                errors.exercise_id ??
                                (set ? undefined : errors.date)
                            }
                        >
                            <NativeSelect
                                id={`${prefix}-exercise`}
                                name="exercise_id"
                                value={exerciseId}
                                onChange={(event) =>
                                    setExerciseId(event.target.value)
                                }
                                required
                            >
                                <option value="" disabled>
                                    Choose an exercise
                                </option>
                                <ExerciseOptions
                                    exercises={exercises}
                                    keyLiftIds={keyLiftIds}
                                />
                            </NativeSelect>
                        </FormField>
                    )}
                    {lastTime && !exercise && (
                        <p className="text-sm text-muted-foreground tabular-nums">
                            Last time, {formatDate(lastTime.date)}:{' '}
                            {lastTime.summary}
                        </p>
                    )}
                    <div
                        // While adding, another exercise starts from its own last time. While editing, edits stay.
                        key={set ? 'edit' : exerciseId}
                        className={cn('grid gap-3', set && 'grid-cols-2')}
                    >
                        <FormField
                            id={`${prefix}-weight`}
                            label={
                                isBodyweight
                                    ? 'Added weight (kg)'
                                    : 'Weight (kg)'
                            }
                            help={
                                isBodyweight
                                    ? '0 for body weight alone'
                                    : undefined
                            }
                            error={errors.weight_kg}
                        >
                            {set ? (
                                <Input
                                    id={`${prefix}-weight`}
                                    name="weight_kg"
                                    type="number"
                                    inputMode="decimal"
                                    min={isBodyweight ? '0' : '0.01'}
                                    max="1000"
                                    step="any"
                                    defaultValue={set?.weightKg}
                                    required
                                />
                            ) : (
                                <NumberStepper
                                    id={`${prefix}-weight`}
                                    name="weight_kg"
                                    what={
                                        isBodyweight ? 'added weight' : 'weight'
                                    }
                                    defaultValue={lastTime?.weightKg}
                                    min={isBodyweight ? 0 : 0.01}
                                    max={1000}
                                    step={2.5}
                                    lowestStep={isBodyweight ? 0 : 0.5}
                                    decimals
                                />
                            )}
                        </FormField>
                        <FormField
                            id={`${prefix}-reps`}
                            label="Reps"
                            error={errors.reps}
                        >
                            {set ? (
                                <Input
                                    id={`${prefix}-reps`}
                                    name="reps"
                                    type="number"
                                    inputMode="numeric"
                                    min="1"
                                    max="100"
                                    defaultValue={set?.reps}
                                    required
                                />
                            ) : (
                                <NumberStepper
                                    id={`${prefix}-reps`}
                                    name="reps"
                                    what="reps"
                                    defaultValue={lastTime?.reps}
                                    min={1}
                                    max={100}
                                    step={1}
                                />
                            )}
                        </FormField>
                        <FormField
                            id={`${prefix}-rpe`}
                            label="RPE (optional)"
                            error={errors.rpe}
                        >
                            <Input
                                id={`${prefix}-rpe`}
                                name="rpe"
                                type="number"
                                inputMode="decimal"
                                min="1"
                                max="10"
                                step="0.5"
                                defaultValue={set?.rpe ?? undefined}
                            />
                        </FormField>
                        {set ? (
                            <FormField
                                id={`${prefix}-date`}
                                label="Date"
                                error={errors.date}
                            >
                                <Input
                                    id={`${prefix}-date`}
                                    name="date"
                                    type="date"
                                    max={today}
                                    defaultValue={set.date}
                                    required
                                />
                            </FormField>
                        ) : (
                            <FormField
                                id={`${prefix}-count`}
                                label="Equal sets"
                                error={errors.count}
                            >
                                <NumberStepper
                                    id={`${prefix}-count`}
                                    name="count"
                                    what="equal sets"
                                    defaultValue={1}
                                    min={1}
                                    max={20}
                                    step={1}
                                />
                            </FormField>
                        )}
                    </div>
                    {!set && <input type="hidden" name="date" value={date} />}
                    <Button disabled={processing}>
                        {set ? 'Save set' : 'Add sets'}
                    </Button>
                </>
            )}
        </Form>
    );
}

/** Options for a select, with key lifts first. */
export function ExerciseOptions({
    exercises,
    keyLiftIds,
}: {
    exercises: Exercise[];
    keyLiftIds: number[];
}) {
    const keyLifts = exercises.filter(({ id }) => keyLiftIds.includes(id));
    const others = exercises.filter(({ id }) => !keyLiftIds.includes(id));
    const options = (list: Exercise[]) =>
        list.map((exercise) => (
            <option key={exercise.id} value={exercise.id}>
                {exercise.name}
            </option>
        ));

    return keyLifts.length === 0 ? (
        options(others)
    ) : (
        <>
            <optgroup label="Key lifts">{options(keyLifts)}</optgroup>
            <optgroup label="Other exercises">{options(others)}</optgroup>
        </>
    );
}

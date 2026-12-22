import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { FormField } from '@/components/form-field';
import { NativeSelect } from '@/components/native-select';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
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

/**
 * Adds equal sets to the given day, or edits one set. The figures stay after adding, because the
 * next set is often nearly the same.
 */
export function SetForm({
    today,
    date,
    exercises,
    keyLiftIds,
    set,
    onSaved,
}: {
    today: string;
    date: string;
    exercises: Exercise[];
    keyLiftIds: number[];
    set?: LiftSet;
    onSaved?: () => void;
}) {
    const action = set ? update.form(set.id) : store.form();
    const prefix = set ? 'edit-set' : 'set';
    const [exerciseId, setExerciseId] = useState(
        set ? String(set.exerciseId) : '',
    );
    const isBodyweight = exercises.some(
        (exercise) =>
            String(exercise.id) === exerciseId && exercise.isBodyweight,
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
                    <div className="grid grid-cols-2 gap-3">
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
                        </FormField>
                        <FormField
                            id={`${prefix}-reps`}
                            label="Reps"
                            error={errors.reps}
                        >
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
                                <Input
                                    id={`${prefix}-count`}
                                    name="count"
                                    type="number"
                                    inputMode="numeric"
                                    min="1"
                                    max="20"
                                    defaultValue="1"
                                    required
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

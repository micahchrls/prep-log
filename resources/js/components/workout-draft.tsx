import { useForm } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { DraftFrame } from '@/components/draft-frame';
import { DraftText } from '@/components/draft-text';
import { FormField } from '@/components/form-field';
import { NativeSelect } from '@/components/native-select';
import { ExerciseOptions } from '@/components/set-form';
import type { Exercise } from '@/components/set-form';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { save, store } from '@/routes/workout-drafts';

type Line = {
    exercise: string;
    is_new: boolean;
    is_bodyweight: boolean;
    weight_kg: number | string;
    count: number | string;
    reps: number | string;
    rpe: number | string | null;
};

type Draft = { date: string | null; lines: Line[] };

type Props = {
    today: string;
    date: string;
    exercises: Exercise[];
    keyLiftIds: number[];
};

/** A typed workout that becomes sets once the person has checked it. */
export function WorkoutDraft(props: Props) {
    return (
        <DraftText<Draft>
            id="workout-text"
            label="Describe your workout"
            placeholder="Bench press 3x5 at 80 kg, then 2 sets of 8 pull-ups"
            url={store.url()}
        >
            {(draft, onDone) => (
                <DraftForm
                    {...props}
                    date={draft.date ?? props.date}
                    lines={draft.lines}
                    onDone={onDone}
                />
            )}
        </DraftText>
    );
}

function DraftForm({
    today,
    date,
    lines,
    exercises,
    keyLiftIds,
    onDone,
}: Props & { lines: Line[]; onDone: (saved: boolean) => void }) {
    const form = useForm({ date, lines });
    // Errors of single lines have keys such as "lines.0.reps".
    const errors = form.errors as Record<string, string | undefined>;

    const change = (index: number, changes: Partial<Line>) =>
        form.setData(
            'lines',
            form.data.lines.map((line, position) =>
                position === index ? { ...line, ...changes } : line,
            ),
        );

    /** A new exercise is saved once, so all its lines share this. */
    const changeBodyweight = (exercise: string, isBodyweight: boolean) =>
        form.setData(
            'lines',
            form.data.lines.map((line) =>
                line.is_new && nameKey(line.exercise) === nameKey(exercise)
                    ? { ...line, is_bodyweight: isBodyweight }
                    : line,
            ),
        );

    const remove = (index: number) => {
        form.clearErrors();
        form.setData(
            'lines',
            form.data.lines.filter((_, position) => position !== index),
        );
    };

    const hasNew = form.data.lines.some((line) => line.is_new);

    return (
        <DraftFrame
            note={
                hasNew
                    ? 'Nothing is saved yet. Saving also adds the new exercises to your list.'
                    : 'Nothing is saved yet.'
            }
            today={today}
            date={form.data.date}
            onDateChange={(chosen) => form.setData('date', chosen)}
            errors={errors}
            saveLabel="Save workout"
            canSave={form.data.lines.length > 0}
            processing={form.processing}
            onSave={() =>
                form.post(save.url(), {
                    preserveScroll: true,
                    onSuccess: () => onDone(true),
                })
            }
            onDiscard={() => onDone(false)}
        >
            {form.data.lines.map((line, index) => (
                <SetLine
                    key={index}
                    line={line}
                    index={index}
                    count={form.data.lines.length}
                    errors={errors}
                    exercises={exercises}
                    keyLiftIds={keyLiftIds}
                    onChange={(changes) => change(index, changes)}
                    onBodyweightChange={(isBodyweight) =>
                        changeBodyweight(line.exercise, isBodyweight)
                    }
                    onRemove={() => remove(index)}
                />
            ))}
        </DraftFrame>
    );
}

/** Letter case and spacing don't make a name different, as on the server. */
function nameKey(name: string): string {
    return name.trim().replace(/\s+/g, ' ').toLowerCase();
}

function SetLine({
    line,
    index,
    count,
    errors,
    exercises,
    keyLiftIds,
    onChange,
    onBodyweightChange,
    onRemove,
}: {
    line: Line;
    index: number;
    count: number;
    errors: Record<string, string | undefined>;
    exercises: Exercise[];
    keyLiftIds: number[];
    onChange: (changes: Partial<Line>) => void;
    onBodyweightChange: (isBodyweight: boolean) => void;
    onRemove: () => void;
}) {
    const id = (field: string) => `draft-${index}-${field}`;
    const error = (field: string) => errors[`lines.${index}.${field}`];
    const known = exercises.find(({ name }) => name === line.exercise);

    return (
        <fieldset className="grid gap-3 rounded-md border bg-card p-3">
            <legend className="sr-only">
                Exercise {index + 1} of {count}
            </legend>
            <div className="flex items-end gap-2">
                <FormField
                    id={id('exercise')}
                    label="Exercise"
                    error={line.is_new ? undefined : error('exercise')}
                    className="min-w-0 flex-1"
                >
                    <NativeSelect
                        id={id('exercise')}
                        value={line.is_new ? '' : String(known?.id ?? '')}
                        onChange={(event) => {
                            const chosen = exercises.find(
                                (exercise) =>
                                    String(exercise.id) === event.target.value,
                            );

                            onChange(
                                chosen
                                    ? {
                                          exercise: chosen.name,
                                          is_new: false,
                                          is_bodyweight: chosen.isBodyweight,
                                      }
                                    : { is_new: true },
                            );
                        }}
                    >
                        <option value="">New exercise</option>
                        <ExerciseOptions
                            exercises={exercises}
                            keyLiftIds={keyLiftIds}
                        />
                    </NativeSelect>
                </FormField>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    aria-label={`Remove ${line.exercise || 'this exercise'}`}
                    onClick={onRemove}
                >
                    <Trash2 aria-hidden />
                </Button>
            </div>
            {line.is_new && (
                <>
                    <FormField
                        id={id('name')}
                        label="Name of the new exercise"
                        error={error('exercise')}
                    >
                        <Input
                            id={id('name')}
                            value={line.exercise}
                            maxLength={80}
                            required
                            autoComplete="off"
                            onChange={(event) =>
                                onChange({ exercise: event.target.value })
                            }
                        />
                    </FormField>
                    <div className="flex items-center">
                        <Checkbox
                            id={id('bodyweight')}
                            checked={line.is_bodyweight}
                            onCheckedChange={(checked) =>
                                onBodyweightChange(checked === true)
                            }
                        />
                        <Label
                            htmlFor={id('bodyweight')}
                            className="flex min-h-11 flex-1 items-center pl-2"
                        >
                            Done with body weight
                        </Label>
                    </div>
                </>
            )}
            <div className="grid grid-cols-2 gap-3">
                <FormField
                    id={id('weight')}
                    label={
                        line.is_bodyweight ? 'Added weight (kg)' : 'Weight (kg)'
                    }
                    help={
                        line.is_bodyweight
                            ? '0 for body weight alone'
                            : undefined
                    }
                    error={error('weight_kg')}
                >
                    <Input
                        id={id('weight')}
                        type="number"
                        inputMode="decimal"
                        min={line.is_bodyweight ? '0' : '0.01'}
                        max="1000"
                        step="any"
                        required
                        value={line.weight_kg}
                        onChange={(event) =>
                            onChange({ weight_kg: event.target.value })
                        }
                    />
                </FormField>
                <FormField id={id('reps')} label="Reps" error={error('reps')}>
                    <Input
                        id={id('reps')}
                        type="number"
                        inputMode="numeric"
                        min="1"
                        max="100"
                        required
                        value={line.reps}
                        onChange={(event) =>
                            onChange({ reps: event.target.value })
                        }
                    />
                </FormField>
                <FormField
                    id={id('count')}
                    label="Equal sets"
                    error={error('count')}
                >
                    <Input
                        id={id('count')}
                        type="number"
                        inputMode="numeric"
                        min="1"
                        max="20"
                        required
                        value={line.count}
                        onChange={(event) =>
                            onChange({ count: event.target.value })
                        }
                    />
                </FormField>
                <FormField
                    id={id('rpe')}
                    label="RPE (optional)"
                    error={error('rpe')}
                >
                    <Input
                        id={id('rpe')}
                        type="number"
                        inputMode="decimal"
                        min="1"
                        max="10"
                        step="0.5"
                        value={line.rpe ?? ''}
                        onChange={(event) =>
                            onChange({ rpe: event.target.value || null })
                        }
                    />
                </FormField>
            </div>
        </fieldset>
    );
}

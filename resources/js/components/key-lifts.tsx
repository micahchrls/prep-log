import { Form, router } from '@inertiajs/react';
import { X } from 'lucide-react';
import { FormField } from '@/components/form-field';
import { NativeSelect } from '@/components/native-select';
import { ExerciseOptions } from '@/components/set-form';
import type { Exercise } from '@/components/set-form';
import { Button } from '@/components/ui/button';
import { destroy, store } from '@/routes/key-lifts';

/** The exercises strength is judged by. */
export function KeyLifts({
    exercises,
    keyLiftIds,
    max,
}: {
    exercises: Exercise[];
    keyLiftIds: number[];
    max: number;
}) {
    const chosen = exercises.filter(({ id }) => keyLiftIds.includes(id));

    return (
        <section className="grid gap-3">
            <div>
                <h3 className="font-medium">Key lifts</h3>
                <p className="text-sm text-muted-foreground">
                    Choose up to {max} exercises to judge your strength by.
                </p>
            </div>
            {chosen.length > 0 && (
                <ul className="divide-y rounded-md border bg-card">
                    {chosen.map((exercise) => (
                        <li
                            key={exercise.id}
                            className="flex items-center gap-2 py-1 pr-1 pl-3 text-sm"
                        >
                            <span className="min-w-0 flex-1 break-words">
                                {exercise.name}
                            </span>
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label={`Remove ${exercise.name} from key lifts`}
                                onClick={() =>
                                    router.delete(destroy.url(exercise.id), {
                                        preserveScroll: true,
                                    })
                                }
                            >
                                <X aria-hidden />
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
            {chosen.length < max && (
                <Form
                    {...store.form()}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                >
                    {({ processing, errors }) => (
                        <FormField
                            id="key-lift"
                            label="Add a key lift"
                            error={errors.exercise_id}
                        >
                            <div className="flex gap-2">
                                <NativeSelect
                                    id="key-lift"
                                    name="exercise_id"
                                    defaultValue=""
                                    required
                                >
                                    <option value="" disabled>
                                        Choose an exercise
                                    </option>
                                    <ExerciseOptions
                                        exercises={exercises.filter(
                                            ({ id }) =>
                                                !keyLiftIds.includes(id),
                                        )}
                                        keyLiftIds={[]}
                                    />
                                </NativeSelect>
                                <Button
                                    variant="secondary"
                                    disabled={processing}
                                >
                                    Add
                                </Button>
                            </div>
                        </FormField>
                    )}
                </Form>
            )}
        </section>
    );
}

import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { FormField } from '@/components/form-field';
import InputError from '@/components/input-error';
import type { TargetFiguresData } from '@/components/target-figures';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatWhole } from '@/lib/goals';
import { store } from '@/routes/targets';

const macros = [
    { name: 'protein', label: 'Protein (g)', kcalPerGram: 4 },
    { name: 'carbs', label: 'Carbs (g)', kcalPerGram: 4 },
    { name: 'fat', label: 'Fat (g)', kcalPerGram: 9 },
] as const;

/** Sets the current goal's target by hand. Calories follow from the grams. */
export function SetTargetForm({
    target,
    calorieFloor,
}: {
    target: TargetFiguresData;
    calorieFloor: number;
}) {
    const [grams, setGrams] = useState({
        protein: String(target.protein),
        carbs: String(target.carbs),
        fat: String(target.fat),
    });
    const calories = macros.reduce(
        (total, { name, kcalPerGram }) =>
            total + Number(grams[name]) * kcalPerGram,
        0,
    );

    return (
        <details className="text-sm">
            <summary className="w-fit cursor-pointer rounded-sm py-3 font-medium text-primary underline-offset-4 outline-none hover:underline focus-visible:ring-[3px] focus-visible:ring-ring">
                Set targets by hand
            </summary>
            <Form
                {...store.form()}
                options={{ preserveScroll: true }}
                className="mt-3 grid gap-3"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid grid-cols-3 gap-3">
                            {macros.map(({ name, label }) => (
                                <FormField
                                    key={name}
                                    id={`target-${name}`}
                                    label={label}
                                    error={errors[name]}
                                >
                                    <Input
                                        id={`target-${name}`}
                                        name={name}
                                        type="number"
                                        inputMode="numeric"
                                        min="0"
                                        max="1000"
                                        step="1"
                                        value={grams[name]}
                                        onChange={(event) =>
                                            setGrams({
                                                ...grams,
                                                [name]: event.target.value,
                                            })
                                        }
                                        required
                                    />
                                </FormField>
                            ))}
                        </div>
                        <p aria-live="polite">
                            Adds up to {formatWhole(calories)} kcal a day.
                            {calories < calorieFloor &&
                                ` The lowest Prep Log allows is ${formatWhole(calorieFloor)} kcal.`}
                        </p>
                        <InputError message={errors.calories} role="alert" />
                        <Button disabled={processing}>Save target</Button>
                    </>
                )}
            </Form>
        </details>
    );
}

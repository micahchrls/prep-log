import { Form } from '@inertiajs/react';
import { FormField } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { store, update } from '@/routes/food-entries';

export type FoodEntry = {
    id: number;
    date: string;
    name: string;
    calories: number;
    protein: number;
    carbs: number;
    fat: number;
    isEstimate: boolean;
};

export const figures = [
    { name: 'calories', label: 'Calories (kcal)', max: 20000 },
    { name: 'protein', label: 'Protein (g)', max: 2000 },
    { name: 'carbs', label: 'Carbs (g)', max: 2000 },
    { name: 'fat', label: 'Fat (g)', max: 2000 },
] as const;

/** Adds food to the given day, or edits an entry, which can then move to another day. */
export function FoodEntryForm({
    today,
    date,
    entry,
    onSaved,
}: {
    today: string;
    date: string;
    entry?: FoodEntry;
    onSaved?: () => void;
}) {
    const action = entry ? update.form(entry.id) : store.form();
    const prefix = entry ? 'edit-food' : 'food';

    return (
        <Form
            {...action}
            options={{ preserveScroll: true }}
            resetOnSuccess
            onSuccess={onSaved}
            className="grid gap-3"
        >
            {({ processing, errors }) => (
                <>
                    <FormField
                        id={`${prefix}-name`}
                        label="Food"
                        error={errors.name ?? (entry ? undefined : errors.date)}
                    >
                        <Input
                            id={`${prefix}-name`}
                            name="name"
                            maxLength={120}
                            defaultValue={entry?.name}
                            placeholder="Porridge, or the whole day"
                            autoComplete="off"
                            required
                        />
                    </FormField>
                    <div className="grid grid-cols-2 gap-3">
                        {figures.map((figure) => (
                            <FormField
                                key={figure.name}
                                id={`${prefix}-${figure.name}`}
                                label={figure.label}
                                error={errors[figure.name]}
                            >
                                <Input
                                    id={`${prefix}-${figure.name}`}
                                    name={figure.name}
                                    type="number"
                                    inputMode="decimal"
                                    min="0"
                                    max={figure.max}
                                    step="0.1"
                                    defaultValue={entry?.[figure.name]}
                                    required
                                />
                            </FormField>
                        ))}
                    </div>
                    {entry ? (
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
                                defaultValue={entry.date}
                                required
                            />
                        </FormField>
                    ) : (
                        <input type="hidden" name="date" value={date} />
                    )}
                    <label className="flex min-h-9 items-center gap-3 text-sm">
                        <input
                            type="checkbox"
                            name="is_estimate"
                            value="1"
                            defaultChecked={entry?.isEstimate}
                            className="size-4 accent-foreground"
                        />
                        These figures are an estimate
                    </label>
                    <Button disabled={processing}>
                        {entry ? 'Save food' : 'Add food'}
                    </Button>
                </>
            )}
        </Form>
    );
}

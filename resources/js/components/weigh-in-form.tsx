import { Form } from '@inertiajs/react';
import { FormField } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { store, update } from '@/routes/weigh-ins';

/** Adds a weigh-in, or edits the given one. */
export function WeighInForm({
    today,
    weighIn,
    weightToday,
    onSaved,
}: {
    today: string;
    weighIn?: { id: number; date: string; weightKg: number };
    weightToday?: number | null;
    onSaved?: () => void;
}) {
    const action = weighIn ? update.form(weighIn.id) : store.form();
    const prefix = weighIn ? 'edit-weigh-in' : 'weigh-in';

    return (
        <Form
            {...action}
            options={{ preserveScroll: true }}
            onSuccess={onSaved}
            className="grid gap-3"
        >
            {({ processing, errors }) => (
                <>
                    <div className="grid grid-cols-2 gap-3">
                        <FormField
                            id={`${prefix}-weight`}
                            label="Weight (kg)"
                            error={errors.weight_kg}
                        >
                            <Input
                                id={`${prefix}-weight`}
                                name="weight_kg"
                                type="number"
                                inputMode="decimal"
                                min="30"
                                max="300"
                                step="0.01"
                                defaultValue={
                                    weighIn?.weightKg ?? weightToday ?? ''
                                }
                                required
                            />
                        </FormField>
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
                                defaultValue={weighIn?.date ?? today}
                                required
                            />
                        </FormField>
                    </div>
                    <p className="text-sm text-muted-foreground">
                        Saving replaces any weigh-in already on that date.
                    </p>
                    <Button disabled={processing}>Save weigh-in</Button>
                </>
            )}
        </Form>
    );
}

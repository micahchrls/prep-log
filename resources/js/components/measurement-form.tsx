import { Form } from '@inertiajs/react';
import { FormField } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { store, update } from '@/routes/measurements';

export const siteNames = {
    waist: 'Waist',
    chest: 'Chest',
    arm: 'Arm',
    thigh: 'Thigh',
} as const;

export type Site = keyof typeof siteNames;

export type MeasurementRecord = { id: number; date: string } & Record<
    Site,
    number | null
>;

/** Adds the measurements of one date, or edits a record. */
export function MeasurementForm({
    today,
    record,
    onSaved,
}: {
    today: string;
    record?: MeasurementRecord;
    onSaved?: () => void;
}) {
    const action = record ? update.form(record.id) : store.form();
    const prefix = record ? 'edit-measurement' : 'measurement';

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
                    <div className="grid grid-cols-2 gap-3">
                        {(Object.keys(siteNames) as Site[]).map((site) => (
                            <FormField
                                key={site}
                                id={`${prefix}-${site}`}
                                label={`${siteNames[site]} (cm)`}
                                error={errors[`${site}_cm`]}
                            >
                                <Input
                                    id={`${prefix}-${site}`}
                                    name={`${site}_cm`}
                                    type="number"
                                    inputMode="decimal"
                                    min="10"
                                    max="300"
                                    step="0.1"
                                    defaultValue={record?.[site] ?? undefined}
                                />
                            </FormField>
                        ))}
                    </div>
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
                            defaultValue={record?.date ?? today}
                            required
                        />
                    </FormField>
                    <p className="text-sm text-muted-foreground">
                        Fill in at least one. Saving replaces everything already
                        recorded on that date.
                    </p>
                    <Button disabled={processing}>Save measurements</Button>
                </>
            )}
        </Form>
    );
}

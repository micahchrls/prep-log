import { Form, Head } from '@inertiajs/react';
import { BodyDetailFields } from '@/components/body-detail-fields';
import type { ActivityLevel } from '@/components/body-detail-fields';
import { FormField } from '@/components/form-field';
import Heading from '@/components/heading';
import { HealthQuestion } from '@/components/health-question';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { create, store } from '@/routes/setup';

export default function Setup({
    activityLevels,
}: {
    activityLevels: ActivityLevel[];
}) {
    return (
        <>
            <Head title="Set-up" />
            <div className="max-w-xl p-4 md:p-6">
                <Heading
                    title="Set-up"
                    description="These details decide what your targets can be. You can change them later."
                />

                <Form {...store.form()} className="grid gap-6">
                    {({ processing, errors }) => (
                        <>
                            <BodyDetailFields
                                activityLevels={activityLevels}
                                errors={errors}
                            />

                            <FormField
                                id="weight_kg"
                                label="Weight today (kg)"
                                help="Saved as your first weigh-in."
                                error={errors.weight_kg}
                            >
                                <Input
                                    id="weight_kg"
                                    name="weight_kg"
                                    type="number"
                                    inputMode="decimal"
                                    min="30"
                                    max="300"
                                    step="0.01"
                                    required
                                />
                            </FormField>

                            <HealthQuestion error={errors.health_condition} />

                            <Button size="lg" disabled={processing}>
                                Finish set-up
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

Setup.layout = {
    breadcrumbs: [{ title: 'Set-up', href: create() }],
};

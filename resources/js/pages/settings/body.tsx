import { Form, Head } from '@inertiajs/react';
import { BodyDetailFields } from '@/components/body-detail-fields';
import type {
    ActivityLevel,
    BodyDetails,
} from '@/components/body-detail-fields';
import Heading from '@/components/heading';
import { HealthQuestion } from '@/components/health-question';
import { Button } from '@/components/ui/button';
import { edit, update } from '@/routes/body-settings';
import { update as updateHealthAnswer } from '@/routes/health-answer';

export default function BodySettings({
    details,
    activityLevels,
    trackingOnly,
}: {
    details: BodyDetails;
    activityLevels: ActivityLevel[];
    trackingOnly: boolean;
}) {
    return (
        <>
            <Head title="Body and health" />

            <h1 className="sr-only">Body and health</h1>

            <section>
                <Heading
                    title="Body details"
                    description="Changes count from your next goal. Your current target stays, unless it is below the lowest one allowed for you."
                    variant="small"
                />
                <Form
                    {...update.form()}
                    options={{ preserveScroll: true }}
                    className="mt-6 grid gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <BodyDetailFields
                                details={details}
                                activityLevels={activityLevels}
                                errors={errors}
                            />
                            <Button
                                disabled={processing}
                                className="justify-self-start"
                            >
                                Save details
                            </Button>
                        </>
                    )}
                </Form>
            </section>

            <section>
                <Heading
                    title="Health"
                    description="Changing to yes ends your current goal. Everything you logged stays."
                    variant="small"
                />
                <Form
                    {...updateHealthAnswer.form()}
                    options={{ preserveScroll: true }}
                    className="mt-6 grid gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <HealthQuestion
                                answer={trackingOnly}
                                error={errors.health_condition}
                            />
                            <Button
                                disabled={processing}
                                className="justify-self-start"
                            >
                                Save answer
                            </Button>
                        </>
                    )}
                </Form>
            </section>
        </>
    );
}

BodySettings.layout = {
    breadcrumbs: [{ title: 'Body and health', href: edit() }],
};

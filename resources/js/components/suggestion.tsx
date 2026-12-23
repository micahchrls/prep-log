import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { TargetFigures } from '@/components/target-figures';
import type { TargetFiguresData } from '@/components/target-figures';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/dates';
import { decide } from '@/routes/check-ins';

export type Decision = 'accepted' | 'rejected' | 'expired';

const decisionTexts: Record<Decision, (date: string) => string> = {
    accepted: (date) => `You accepted this on ${date}.`,
    rejected: (date) => `You rejected this on ${date}.`,
    expired: (date) =>
        `Expired on ${date}, because your goal or target changed or a newer check-in replaced it.`,
};

/** A suggested target, with accept and reject while it waits for a decision. */
export function Suggestion({
    checkInId,
    suggestion,
    decision,
    decidedOn,
}: {
    checkInId: number;
    suggestion: TargetFiguresData;
    decision: Decision | null;
    decidedOn: string | null;
}) {
    return (
        <div className="grid gap-3 rounded-md border bg-card p-3">
            <h4 className="text-sm font-medium">Suggested daily target</h4>
            <TargetFigures target={suggestion} />
            {decision && decidedOn ? (
                <p className="text-sm text-muted-foreground">
                    {decisionTexts[decision](formatDate(decidedOn))}
                </p>
            ) : (
                <Form
                    {...decide.form(checkInId)}
                    options={{ preserveScroll: true }}
                >
                    {({ processing, errors }) => (
                        <div className="grid gap-2">
                            <p className="text-sm text-muted-foreground">
                                Accepting changes your target from today.
                            </p>
                            <div className="grid grid-cols-2 gap-2">
                                <Button
                                    name="decision"
                                    value="accepted"
                                    disabled={processing}
                                >
                                    Accept
                                </Button>
                                <Button
                                    name="decision"
                                    value="rejected"
                                    variant="outline"
                                    disabled={processing}
                                >
                                    Reject
                                </Button>
                            </div>
                            <InputError
                                message={errors.decision}
                                role="alert"
                            />
                        </div>
                    )}
                </Form>
            )}
        </div>
    );
}

import { Form } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import InputError from '@/components/input-error';
import type { TargetFiguresData } from '@/components/target-figures';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/dates';
import { formatWhole } from '@/lib/goals';
import { decide } from '@/routes/check-ins';

export type Decision = 'accepted' | 'rejected' | 'expired';

const decisionTexts: Record<Decision, (date: string) => string> = {
    accepted: (date) => `You accepted this on ${date}.`,
    rejected: (date) => `You rejected this on ${date}.`,
    expired: (date) =>
        `Expired on ${date}, because your goal or target changed or a newer check-in replaced it.`,
};

/** A suggested target next to the one it would replace, with accept and reject while it waits for a decision. */
export function Suggestion({
    checkInId,
    before,
    suggestion,
    decision,
    decidedOn,
}: {
    checkInId: number;
    /** The calories the target had at the check-in, not today's. */
    before: number | null;
    suggestion: TargetFiguresData;
    decision: Decision | null;
    decidedOn: string | null;
}) {
    return (
        <div className="grid gap-4">
            <h3 className="font-semibold">Suggested daily target</h3>
            <dl className="flex items-end gap-4 tabular-nums">
                {before !== null && (
                    <div>
                        <dt className="text-sm text-muted-foreground">
                            {decision ? 'Before' : 'Now'}
                        </dt>
                        <dd className="flex items-center gap-4 text-2xl font-semibold text-muted-foreground">
                            <span>
                                {formatWhole(before)}
                                <span className="sr-only"> kcal</span>
                            </span>
                            <ArrowRight
                                aria-hidden
                                className="size-5 shrink-0"
                            />
                        </dd>
                    </div>
                )}
                <div>
                    <dt className="text-sm text-muted-foreground">Suggested</dt>
                    <dd className="text-4xl leading-none font-bold">
                        {formatWhole(suggestion.calories)}{' '}
                        <span className="text-base font-normal text-muted-foreground">
                            kcal
                        </span>
                    </dd>
                </div>
            </dl>
            <dl className="grid grid-cols-3 gap-3 border-t pt-3.5 text-sm tabular-nums">
                {(['protein', 'carbs', 'fat'] as const).map((macro) => (
                    <div key={macro} className="flex flex-col-reverse">
                        <dt className="text-muted-foreground">{macro}</dt>
                        <dd className="text-lg font-semibold">
                            {suggestion[macro]} g
                        </dd>
                    </div>
                ))}
            </dl>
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
                                    value="rejected"
                                    variant="outline"
                                    disabled={processing}
                                >
                                    Reject
                                </Button>
                                <Button
                                    name="decision"
                                    value="accepted"
                                    disabled={processing}
                                >
                                    Accept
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

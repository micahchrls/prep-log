import { Form, Head, Link } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import {
    FiguresUsed,
    Reasons,
    resultNames,
} from '@/components/check-in-result';
import type {
    CheckInFigures,
    CheckInResultName,
} from '@/components/check-in-result';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { TargetFigures } from '@/components/target-figures';
import type { TargetFiguresData } from '@/components/target-figures';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/dates';
import { goalNames } from '@/lib/goals';
import type { GoalType } from '@/lib/goals';
import { checkIn, dashboard, goal as goalPage } from '@/routes';
import { store } from '@/routes/check-ins';

type SavedCheckIn = {
    id: number;
    date: string;
    result: CheckInResultName;
    reasons: string[];
    figures: CheckInFigures;
    suggestion: TargetFiguresData | null;
};

type Props = {
    goal: { type: GoalType } | null;
    /** The first day the next one can be judged. */
    nextOn: string | null;
    canRun: boolean;
    /** Set while losing over 1% a week, whatever the goal. */
    fastLoss: { weeklyRate: number; isBelowTarget: boolean } | null;
    unjudged: { result: CheckInResultName; reasons: string[] } | null;
    latest: SavedCheckIn | null;
};

export default function CheckIn({
    goal,
    nextOn,
    canRun,
    fastLoss,
    unjudged,
    latest,
}: Props) {
    return (
        <>
            <Head title="Check-in" />
            <div className="grid max-w-xl gap-8 p-4 md:p-6">
                <section className="grid gap-4">
                    <Heading
                        title="Check-in"
                        description={
                            goal
                                ? `Judges your ${goalNames[goal.type].toLowerCase()} from your logs up to yesterday.`
                                : 'Judges your goal from your logs.'
                        }
                        variant="small"
                    />
                    {fastLoss && (
                        <Alert>
                            <TriangleAlert aria-hidden />
                            <AlertTitle>
                                You&apos;re losing weight fast
                            </AlertTitle>
                            <AlertDescription>
                                <p>
                                    Your average fell by{' '}
                                    {Math.abs(fastLoss.weeklyRate)}% last week.
                                    Losing over 1% a week can cost you muscle
                                    and energy.
                                </p>
                                {fastLoss.isBelowTarget && (
                                    <p>
                                        You ate less than your target. Eat up to
                                        it.
                                    </p>
                                )}
                            </AlertDescription>
                        </Alert>
                    )}
                    {goal ? (
                        <Run
                            nextOn={nextOn}
                            canRun={canRun}
                            isFirst={latest === null}
                        />
                    ) : (
                        <p className="text-sm">
                            <Link
                                href={goalPage()}
                                className="font-medium underline underline-offset-4"
                            >
                                Choose a goal
                            </Link>{' '}
                            first.
                        </p>
                    )}
                    {unjudged && (
                        <div
                            role="status"
                            className="grid gap-2 rounded-md border p-3"
                        >
                            <h3 className="font-medium">
                                {resultNames[unjudged.result]}
                            </h3>
                            <Reasons reasons={unjudged.reasons} />
                            <p className="text-sm text-muted-foreground">
                                Nothing was changed or saved. You can try again
                                any day.
                            </p>
                        </div>
                    )}
                </section>
                {latest && <Latest checkIn={latest} />}
            </div>
        </>
    );
}

function Run({
    nextOn,
    canRun,
    isFirst,
}: {
    nextOn: string | null;
    canRun: boolean;
    isFirst: boolean;
}) {
    return (
        <>
            {nextOn && (
                <p className="text-sm">
                    {isFirst
                        ? `Your first check-in can be judged from ${formatDate(nextOn)}.`
                        : `Your next check-in can be judged from ${formatDate(nextOn)}.`}
                </p>
            )}
            {canRun && (
                <Form {...store.form()} options={{ preserveScroll: true }}>
                    {({ processing, errors }) => (
                        <div className="grid gap-2">
                            <Button disabled={processing}>Run check-in</Button>
                            <InputError
                                message={errors.check_in}
                                role="alert"
                            />
                        </div>
                    )}
                </Form>
            )}
        </>
    );
}

function Latest({ checkIn }: { checkIn: SavedCheckIn }) {
    return (
        <section className="grid gap-3">
            <div>
                <p className="text-sm text-muted-foreground">
                    {formatDate(checkIn.date)}
                </p>
                <h3 className="text-lg font-semibold">
                    {resultNames[checkIn.result]}
                </h3>
            </div>
            <Reasons reasons={checkIn.reasons} />
            {checkIn.suggestion && (
                <div className="grid gap-2 rounded-md border p-3">
                    <h4 className="text-sm font-medium">
                        Suggested daily target
                    </h4>
                    <TargetFigures target={checkIn.suggestion} />
                    <p className="text-sm text-muted-foreground">
                        Your target hasn&apos;t changed. To use this one, set it
                        under{' '}
                        <Link
                            href={goalPage()}
                            className="underline underline-offset-4"
                        >
                            Goal
                        </Link>
                        .
                    </p>
                </div>
            )}
            <FiguresUsed figures={checkIn.figures} />
        </section>
    );
}

CheckIn.layout = {
    breadcrumbs: [
        { title: 'Today', href: dashboard() },
        { title: 'Check-in', href: checkIn() },
    ],
};

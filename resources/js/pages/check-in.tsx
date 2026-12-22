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
import { StopCutAlert } from '@/components/stop-cut-alert';
import { Suggestion } from '@/components/suggestion';
import type { Decision } from '@/components/suggestion';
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
    goal: GoalType;
    date: string;
    result: CheckInResultName;
    reasons: string[];
    figures: CheckInFigures;
    suggestion: TargetFiguresData | null;
    decision: Decision | null;
    decidedOn: string | null;
};

type Props = {
    goal: { type: GoalType } | null;
    /** The first day the next one can be judged. */
    nextOn: string | null;
    canRun: boolean;
    /** Set while losing over 1% a week, whatever the goal. */
    fastLoss: {
        weeklyRate: number;
        isBelowTarget: boolean;
        /** After two weeks in a row, unless they ate below their target. */
        suggestsRaise: boolean;
    } | null;
    /** On a cut with a BMI below 18.5. */
    stopCut: boolean;
    unjudged: { result: CheckInResultName; reasons: string[] } | null;
    latest: SavedCheckIn | null;
    /** The other judged ones, of every goal, newest first. */
    history: SavedCheckIn[];
};

export default function CheckIn({
    goal,
    nextOn,
    canRun,
    fastLoss,
    stopCut,
    unjudged,
    latest,
    history,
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
                    {stopCut && <StopCutAlert />}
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
                                {fastLoss.suggestsRaise && (
                                    <p>
                                        You also lost over 1% the week before.
                                        Consider setting a higher target by hand
                                        on the{' '}
                                        <Link
                                            href={goalPage()}
                                            className="font-medium text-foreground underline underline-offset-4"
                                        >
                                            Goal screen
                                        </Link>
                                        .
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
                {history.length > 0 && <History checkIns={history} />}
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
            <Details checkIn={checkIn} />
        </section>
    );
}

function Details({ checkIn }: { checkIn: SavedCheckIn }) {
    return (
        <>
            <Reasons reasons={checkIn.reasons} />
            {checkIn.suggestion && (
                <Suggestion
                    checkInId={checkIn.id}
                    suggestion={checkIn.suggestion}
                    decision={checkIn.decision}
                    decidedOn={checkIn.decidedOn}
                />
            )}
            <FiguresUsed figures={checkIn.figures} />
        </>
    );
}

function History({ checkIns }: { checkIns: SavedCheckIn[] }) {
    return (
        <section className="grid gap-3">
            <h3 className="font-medium">Earlier check-ins</h3>
            <ul className="divide-y rounded-md border">
                {checkIns.map((checkIn) => (
                    <li key={checkIn.id}>
                        <details>
                            <summary className="cursor-pointer rounded-md px-3 py-2 text-sm outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
                                <span className="font-medium">
                                    {resultNames[checkIn.result]}
                                </span>
                                <span className="block text-muted-foreground">
                                    {formatDate(checkIn.date)},{' '}
                                    {goalNames[checkIn.goal].toLowerCase()} goal
                                    {checkIn.decision &&
                                        `, ${checkIn.decision}`}
                                </span>
                            </summary>
                            <div className="grid gap-3 px-3 pb-3">
                                <Details checkIn={checkIn} />
                            </div>
                        </details>
                    </li>
                ))}
            </ul>
        </section>
    );
}

CheckIn.layout = {
    breadcrumbs: [
        { title: 'Today', href: dashboard() },
        { title: 'Check-in', href: checkIn() },
    ],
};

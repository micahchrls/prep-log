import { Form, Head, Link } from '@inertiajs/react';
import {
    FiguresUsed,
    Reasons,
    resultNames,
} from '@/components/check-in-result';
import type {
    CheckInFigures,
    CheckInResultName,
} from '@/components/check-in-result';
import { FastLossAlert } from '@/components/fast-loss-alert';
import type { FastLoss } from '@/components/fast-loss-alert';
import InputError from '@/components/input-error';
import { Panel } from '@/components/panel';
import { StopCutAlert } from '@/components/stop-cut-alert';
import { Suggestion } from '@/components/suggestion';
import type { Decision } from '@/components/suggestion';
import type { TargetFiguresData } from '@/components/target-figures';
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
    /** The calories of the target it judged. */
    before: number | null;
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
    fastLoss: FastLoss | null;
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
            <div className="grid max-w-6xl gap-3 p-4 md:gap-5 md:p-6">
                <section className="grid gap-3 md:gap-5">
                    <header>
                        <h2 className="text-2xl font-bold">Check-in</h2>
                        <p className="text-sm text-muted-foreground">
                            {goal
                                ? `Judges your ${goalNames[goal.type].toLowerCase()} from your logs up to yesterday.`
                                : 'Judges your goal from your logs.'}
                        </p>
                    </header>
                    {stopCut && <StopCutAlert />}
                    {fastLoss && <FastLossAlert fastLoss={fastLoss} />}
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
                                className="font-medium text-primary underline underline-offset-4"
                            >
                                Choose a goal
                            </Link>{' '}
                            first.
                        </p>
                    )}
                    {unjudged && (
                        <div
                            role="status"
                            className="grid gap-3 rounded-2xl border bg-card p-4.5 md:p-6"
                        >
                            <h3 className="text-2xl font-bold">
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
                            <Button
                                size="lg"
                                disabled={processing}
                                className="sm:w-fit"
                            >
                                Run check-in
                            </Button>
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
        <div className="grid items-start gap-3 md:gap-5 lg:grid-cols-2">
            <Panel aria-labelledby="result-heading">
                <div>
                    <p className="text-sm text-muted-foreground">
                        {formatDate(checkIn.date)}
                    </p>
                    <h3 id="result-heading" className="text-2xl font-bold">
                        {resultNames[checkIn.result]}
                    </h3>
                </div>
                <Reasons reasons={checkIn.reasons} />
                <FiguresUsed figures={checkIn.figures} />
            </Panel>
            {checkIn.suggestion && (
                <Panel>
                    <CheckInSuggestion checkIn={checkIn} />
                </Panel>
            )}
        </div>
    );
}

function CheckInSuggestion({ checkIn }: { checkIn: SavedCheckIn }) {
    return (
        checkIn.suggestion && (
            <Suggestion
                checkInId={checkIn.id}
                before={checkIn.before}
                suggestion={checkIn.suggestion}
                decision={checkIn.decision}
                decidedOn={checkIn.decidedOn}
            />
        )
    );
}

function History({ checkIns }: { checkIns: SavedCheckIn[] }) {
    return (
        <Panel className="gap-2">
            <h3 className="font-semibold">Earlier check-ins</h3>
            <ul className="divide-y">
                {checkIns.map((checkIn) => (
                    <li key={checkIn.id}>
                        <details>
                            <summary className="cursor-pointer rounded-md py-3 text-sm outline-none focus-visible:ring-[3px] focus-visible:ring-ring">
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
                            <div className="grid gap-4 pb-4">
                                <Reasons reasons={checkIn.reasons} />
                                <CheckInSuggestion checkIn={checkIn} />
                                <FiguresUsed figures={checkIn.figures} />
                            </div>
                        </details>
                    </li>
                ))}
            </ul>
        </Panel>
    );
}

CheckIn.layout = {
    breadcrumbs: [
        { title: 'Today', href: dashboard() },
        { title: 'Check-in', href: checkIn() },
    ],
};

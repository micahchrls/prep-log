import { Head, Link } from '@inertiajs/react';
import { FastLossAlert } from '@/components/fast-loss-alert';
import type { FastLoss } from '@/components/fast-loss-alert';
import { FoodDay } from '@/components/food-day';
import type { Food } from '@/components/food-day';
import Heading from '@/components/heading';
import { StopCutAlert } from '@/components/stop-cut-alert';
import { WeighInForm } from '@/components/weigh-in-form';
import { formatDate } from '@/lib/dates';
import { formatChange, goalNames } from '@/lib/goals';
import type { GoalType } from '@/lib/goals';
import type { CoachAccess } from '@/pages/coach';
import { checkIn, dashboard, goal as goalPage } from '@/routes';

type Props = {
    today: string;
    weightToday: number | null;
    weight: { average: number | null; weeklyRate: number | null };
    food: Food;
    coachAccess: CoachAccess;
    /** Missing for someone tracking only, null before a goal is started. */
    goal?: { type: GoalType } | null;
    /** On a cut with a BMI below 18.5. Missing for someone tracking only. */
    stopCut?: boolean;
    /** Set while losing over 1% a week, whatever the goal. Missing for someone tracking only. */
    fastLoss?: FastLoss | null;
};

export default function Today({
    today,
    weightToday,
    weight,
    food,
    coachAccess,
    goal,
    stopCut,
    fastLoss,
}: Props) {
    return (
        <>
            <Head title="Today" />
            <div className="grid max-w-xl gap-6 p-4 md:p-6">
                <Heading
                    title="Today"
                    description={formatDate(today)}
                    variant="small"
                />
                {stopCut && <StopCutAlert />}
                {fastLoss && <FastLossAlert fastLoss={fastLoss} />}
                {goal !== undefined && (
                    <p className="flex items-center justify-between gap-3 rounded-md border bg-card px-3 py-2 text-sm">
                        <span>
                            {goal
                                ? `Goal: ${goalNames[goal.type].toLowerCase()}`
                                : 'No goal yet'}
                        </span>
                        <span className="flex gap-4">
                            <Link
                                href={goalPage()}
                                className="font-medium text-primary underline underline-offset-4"
                            >
                                {goal ? 'Targets' : 'Choose a goal'}
                            </Link>
                            {goal && (
                                <Link
                                    href={checkIn()}
                                    className="font-medium text-primary underline underline-offset-4"
                                >
                                    Check-in
                                </Link>
                            )}
                        </span>
                    </p>
                )}
                <section className="grid gap-3">
                    <h3 className="font-medium">Weight</h3>
                    <WeightFigures weight={weight} />
                    <p className="text-sm text-muted-foreground">
                        Aim for 5 to 7 weigh-ins a week, so that one odd day
                        counts for less.
                    </p>
                    <WeighInForm today={today} weightToday={weightToday} />
                </section>
                <FoodDay coachAccess={coachAccess} today={today} food={food} />
            </div>
        </>
    );
}

function WeightFigures({ weight }: { weight: Props['weight'] }) {
    return (
        <dl className="grid grid-cols-2 gap-3 tabular-nums">
            <div>
                <dt className="text-sm text-muted-foreground">7-day average</dt>
                <dd className="font-semibold">
                    {weight.average === null ? (
                        <Missing>Log your weight</Missing>
                    ) : (
                        `${weight.average.toFixed(1)} kg`
                    )}
                </dd>
            </div>
            <div>
                <dt className="text-sm text-muted-foreground">Weekly rate</dt>
                <dd className="font-semibold">
                    {weight.weeklyRate === null ? (
                        <Missing>
                            Weigh in at least 3 days a week for two weeks
                        </Missing>
                    ) : (
                        formatChange(weight.weeklyRate)
                    )}
                </dd>
            </div>
        </dl>
    );
}

/** What to log to get a figure. */
function Missing({ children }: { children: string }) {
    return <span className="text-sm font-normal">{children}</span>;
}

Today.layout = {
    breadcrumbs: [{ title: 'Today', href: dashboard() }],
};

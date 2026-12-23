import { Head, Link } from '@inertiajs/react';
import { CheckInCard } from '@/components/check-in-card';
import type { NextCheckIn } from '@/components/check-in-card';
import { FastLossAlert } from '@/components/fast-loss-alert';
import type { FastLoss } from '@/components/fast-loss-alert';
import { FoodCard } from '@/components/food-card';
import type { Food } from '@/components/food-card';
import { FoodEntries } from '@/components/food-entries';
import { StopCutAlert } from '@/components/stop-cut-alert';
import { Button } from '@/components/ui/button';
import { WeightCard } from '@/components/weight-card';
import type { Weight } from '@/components/weight-card';
import { formatDay } from '@/lib/dates';
import { goalNames } from '@/lib/goals';
import type { GoalType } from '@/lib/goals';
import type { CoachAccess } from '@/pages/coach';
import { dashboard, goal as goalPage } from '@/routes';

type Props = {
    today: string;
    weightToday: number | null;
    weight: Weight;
    food: Food;
    coachAccess: CoachAccess;
    /** Missing for someone tracking only, null before a goal is started. */
    goal?: { type: GoalType } | null;
    /** Missing for someone tracking only, null without a goal. */
    checkIn?: NextCheckIn | null;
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
    checkIn,
    stopCut,
    fastLoss,
}: Props) {
    return (
        <>
            <Head title="Today" />
            <div className="grid max-w-6xl gap-3 p-4 md:gap-5 md:p-6">
                <header className="flex items-center justify-between gap-3">
                    <div>
                        <h2 className="text-2xl font-bold">Today</h2>
                        <p className="text-sm text-muted-foreground">
                            {formatDay(today)}
                        </p>
                    </div>
                    {goal !== undefined && (
                        <Button asChild variant={goal ? 'outline' : 'default'}>
                            <Link href={goalPage()}>
                                {goal
                                    ? `Goal: ${goalNames[goal.type].toLowerCase()}`
                                    : 'Choose a goal'}
                            </Link>
                        </Button>
                    )}
                </header>
                {stopCut && <StopCutAlert />}
                {fastLoss && <FastLossAlert fastLoss={fastLoss} />}
                {checkIn && <CheckInCard checkIn={checkIn} />}
                <div className="grid gap-3 md:gap-5 lg:grid-cols-2">
                    <FoodCard
                        coachAccess={coachAccess}
                        today={today}
                        food={food}
                    />
                    <WeightCard
                        today={today}
                        weightToday={weightToday}
                        weight={weight}
                    />
                    <FoodEntries today={today} food={food} />
                </div>
            </div>
        </>
    );
}

Today.layout = {
    breadcrumbs: [{ title: 'Today', href: dashboard() }],
};

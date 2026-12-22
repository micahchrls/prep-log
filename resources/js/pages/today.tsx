import { Head, Link } from '@inertiajs/react';
import { FoodDay } from '@/components/food-day';
import type { Food } from '@/components/food-day';
import Heading from '@/components/heading';
import { WeighInForm } from '@/components/weigh-in-form';
import { formatDate } from '@/lib/dates';
import { goalNames } from '@/lib/goals';
import type { GoalType } from '@/lib/goals';
import { dashboard, goal as goalPage } from '@/routes';

type Props = {
    today: string;
    weightToday: number | null;
    food: Food;
    /** Missing for someone tracking only, null before a goal is started. */
    goal?: { type: GoalType } | null;
};

export default function Today({ today, weightToday, food, goal }: Props) {
    return (
        <>
            <Head title="Today" />
            <div className="grid max-w-xl gap-6 p-4 md:p-6">
                <Heading
                    title="Today"
                    description={formatDate(today)}
                    variant="small"
                />
                {goal !== undefined && (
                    <p className="flex items-center justify-between gap-3 rounded-md border px-3 py-2 text-sm">
                        <span>
                            {goal
                                ? `Goal: ${goalNames[goal.type].toLowerCase()}`
                                : 'No goal yet'}
                        </span>
                        <Link
                            href={goalPage()}
                            className="font-medium underline underline-offset-4"
                        >
                            {goal ? 'See targets' : 'Choose a goal'}
                        </Link>
                    </p>
                )}
                <section className="grid gap-3">
                    <h3 className="font-medium">Weight</h3>
                    <WeighInForm today={today} weightToday={weightToday} />
                </section>
                <FoodDay today={today} food={food} />
            </div>
        </>
    );
}

Today.layout = {
    breadcrumbs: [{ title: 'Today', href: dashboard() }],
};

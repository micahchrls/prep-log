import { Head } from '@inertiajs/react';
import { FoodDay } from '@/components/food-day';
import type { Food } from '@/components/food-day';
import Heading from '@/components/heading';
import { WeighInForm } from '@/components/weigh-in-form';
import { formatDate } from '@/lib/dates';
import { dashboard } from '@/routes';

type Props = {
    today: string;
    weightToday: number | null;
    food: Food;
};

export default function Today({ today, weightToday, food }: Props) {
    return (
        <>
            <Head title="Today" />
            <div className="grid max-w-xl gap-6 p-4 md:p-6">
                <Heading
                    title="Today"
                    description={formatDate(today)}
                    variant="small"
                />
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

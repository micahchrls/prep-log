import { router } from '@inertiajs/react';
import { FoodEntryForm } from '@/components/food-entry-form';
import type { FoodEntry } from '@/components/food-entry-form';
import { RowActions } from '@/components/row-actions';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate } from '@/lib/dates';
import { dashboard } from '@/routes';
import { destroy } from '@/routes/food-entries';

export type Food = {
    date: string;
    totals: {
        calories: number;
        protein: number;
        carbs: number;
        fat: number;
    } | null;
    entries: FoodEntry[];
};

/** One day's food: its totals, its entries and a form that adds to it. */
export function FoodDay({ today, food }: { today: string; food: Food }) {
    return (
        <section className="grid gap-4">
            <div className="flex items-center justify-between gap-3">
                <h3 className="font-medium">Food</h3>
                <div>
                    <Label htmlFor="food-day" className="sr-only">
                        Day to show
                    </Label>
                    <Input
                        id="food-day"
                        type="date"
                        max={today}
                        defaultValue={food.date}
                        onChange={(event) => {
                            const date = event.target.value;

                            // Typing a year passes through dates such as 0002-03-10.
                            if (date >= '1900-01-01' && date <= today) {
                                router.get(
                                    dashboard.url({
                                        query: date === today ? {} : { date },
                                    }),
                                    {},
                                    // Keeps focus while a date is typed digit by digit.
                                    {
                                        preserveScroll: true,
                                        preserveState: true,
                                    },
                                );
                            }
                        }}
                    />
                </div>
            </div>

            {food.totals ? (
                <>
                    <Totals totals={food.totals} />
                    <ul className="divide-y rounded-md border">
                        {food.entries.map((entry) => (
                            <li
                                key={entry.id}
                                className="flex items-center gap-2 py-1.5 pr-1 pl-3"
                            >
                                <div className="min-w-0 flex-1 text-sm">
                                    <p className="break-words">
                                        {entry.name}
                                        {entry.isEstimate && (
                                            <span className="text-muted-foreground">
                                                {' '}
                                                (estimate)
                                            </span>
                                        )}
                                    </p>
                                    <p className="text-muted-foreground tabular-nums">
                                        {entry.calories} kcal, {entry.protein} g
                                        protein, {entry.carbs} g carbs,{' '}
                                        {entry.fat} g fat
                                    </p>
                                </div>
                                <RowActions
                                    name={entry.name}
                                    deleteUrl={destroy.url(entry.id)}
                                    editForm={(close) => (
                                        <FoodEntryForm
                                            today={today}
                                            date={food.date}
                                            entry={entry}
                                            onSaved={close}
                                        />
                                    )}
                                />
                            </li>
                        ))}
                    </ul>
                </>
            ) : (
                <p className="text-sm text-muted-foreground">
                    No food logged{' '}
                    {food.date === today
                        ? 'today'
                        : `on ${formatDate(food.date)}`}
                    . Add an entry to see the day&apos;s totals.
                </p>
            )}

            <div className="grid gap-3">
                <h4 className="text-sm font-medium">
                    Add food{' '}
                    {food.date === today
                        ? 'for today'
                        : `for ${formatDate(food.date)}`}
                </h4>
                <FoodEntryForm key={food.date} today={today} date={food.date} />
            </div>
        </section>
    );
}

function Totals({ totals }: { totals: NonNullable<Food['totals']> }) {
    return (
        <dl className="grid grid-cols-4 gap-2 tabular-nums">
            {[
                { label: 'Calories', value: totals.calories },
                { label: 'Protein', value: `${totals.protein} g` },
                { label: 'Carbs', value: `${totals.carbs} g` },
                { label: 'Fat', value: `${totals.fat} g` },
            ].map((total) => (
                <div key={total.label}>
                    <dt className="text-sm text-muted-foreground">
                        {total.label}
                    </dt>
                    <dd className="font-semibold">{total.value}</dd>
                </div>
            ))}
        </dl>
    );
}

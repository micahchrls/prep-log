import { Link, router } from '@inertiajs/react';
import { FoodDraft } from '@/components/food-draft';
import { FoodEntryForm } from '@/components/food-entry-form';
import type { FoodEntry } from '@/components/food-entry-form';
import { RowActions } from '@/components/row-actions';
import type { TargetFiguresData } from '@/components/target-figures';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate } from '@/lib/dates';
import { formatFigure, formatWhole } from '@/lib/goals';
import type { CoachAccess } from '@/pages/coach';
import { coach, dashboard } from '@/routes';
import { destroy } from '@/routes/food-entries';

export type Food = {
    date: string;
    totals: TargetFiguresData | null;
    /** What this day was aimed at. Null without a goal that day. */
    target: TargetFiguresData | null;
    entries: FoodEntry[];
};

/** One day's food: its totals, its entries and a form that adds to it. */
export function FoodDay({
    today,
    food,
    coachAccess,
}: {
    today: string;
    food: Food;
    coachAccess: CoachAccess;
}) {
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
                    <Totals totals={food.totals} target={food.target} />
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
                    {food.target &&
                        ` The target is ${formatWhole(food.target.calories)} kcal and ${food.target.protein} g protein.`}
                </p>
            )}

            {coachAccess === 'ready' && (
                <FoodDraft today={today} date={food.date} />
            )}
            {coachAccess === 'needs_consent' && (
                <p className="text-sm text-muted-foreground">
                    You can also describe what you ate and let the coach fill in
                    the figures.{' '}
                    <Link
                        href={coach()}
                        className="underline underline-offset-4"
                    >
                        Turn on the coach
                    </Link>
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

function Totals({
    totals,
    target,
}: {
    totals: TargetFiguresData;
    target: TargetFiguresData | null;
}) {
    return (
        <dl className="grid grid-cols-2 gap-x-3 gap-y-3 tabular-nums sm:grid-cols-4">
            {(
                [
                    { label: 'Calories', key: 'calories', unit: '' },
                    { label: 'Protein', key: 'protein', unit: ' g' },
                    { label: 'Carbs', key: 'carbs', unit: ' g' },
                    { label: 'Fat', key: 'fat', unit: ' g' },
                ] as const
            ).map(({ label, key, unit }) => (
                <div key={key}>
                    <dt className="text-sm text-muted-foreground">{label}</dt>
                    <dd>
                        <span className="font-semibold">
                            {formatFigure(totals[key])}
                        </span>
                        {target && (
                            <span className="text-sm text-muted-foreground">
                                {' '}
                                of {formatFigure(target[key])}
                                {unit}
                            </span>
                        )}
                        {!target && unit}
                    </dd>
                </div>
            ))}
        </dl>
    );
}

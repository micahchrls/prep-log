import { Link, router } from '@inertiajs/react';
import { FoodDraft } from '@/components/food-draft';
import { FoodEntryForm } from '@/components/food-entry-form';
import type { FoodEntry } from '@/components/food-entry-form';
import { FormSheet } from '@/components/form-sheet';
import { Panel } from '@/components/panel';
import type { TargetFiguresData } from '@/components/target-figures';
import { TurnOnCoach } from '@/components/turn-on-coach';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate } from '@/lib/dates';
import { formatFigure } from '@/lib/goals';
import type { CoachAccess } from '@/pages/coach';
import { dashboard } from '@/routes';

export type Food = {
    date: string;
    totals: TargetFiguresData | null;
    /** What this day was aimed at. Null without a goal that day. */
    target: TargetFiguresData | null;
    /** Such as "865 kcal left" or "120 kcal over". Null without a target. */
    balance: string | null;
    entries: FoodEntry[];
};

/** One day's calories and macros, and the button that adds to them. */
export function FoodCard({
    today,
    food,
    coachAccess,
}: {
    today: string;
    food: Food;
    coachAccess: CoachAccess;
}) {
    const isToday = food.date === today;
    const day = isToday ? 'today' : `on ${formatDate(food.date)}`;

    return (
        <Panel aria-labelledby="food-heading">
            <div className="flex items-center justify-between gap-3">
                <h3 id="food-heading" className="font-semibold">
                    Food {day}
                </h3>
                <DayPicker today={today} date={food.date} />
            </div>
            {!isToday && (
                <p className="flex min-h-11 flex-wrap items-center justify-between gap-x-3 rounded-md bg-muted px-3 text-sm">
                    You&apos;re looking at a past day.
                    <Link
                        href={dashboard()}
                        preserveScroll
                        className="flex min-h-11 items-center font-medium text-primary underline underline-offset-4"
                    >
                        Back to today
                    </Link>
                </p>
            )}

            <Calories food={food} day={day} />
            {(food.totals || food.target) && (
                <Macros totals={food.totals} target={food.target} />
            )}

            <FormSheet
                title={
                    isToday
                        ? 'Log food'
                        : `Log food for ${formatDate(food.date)}`
                }
                trigger={<Button size="lg">Log food</Button>}
            >
                {(close) => (
                    <>
                        {coachAccess === 'ready' && (
                            <FoodDraft
                                today={today}
                                date={food.date}
                                onSaved={close}
                            />
                        )}
                        {coachAccess === 'needs_consent' && (
                            <TurnOnCoach offer="You can also describe what you ate and let the coach fill in the figures." />
                        )}
                        <FoodEntryForm
                            today={today}
                            date={food.date}
                            onSaved={close}
                        />
                    </>
                )}
            </FormSheet>
        </Panel>
    );
}

function DayPicker({ today, date }: { today: string; date: string }) {
    return (
        <div>
            <Label htmlFor="food-day" className="sr-only">
                Day to show
            </Label>
            <Input
                id="food-day"
                type="date"
                max={today}
                defaultValue={date}
                onChange={(event) => {
                    const chosen = event.target.value;

                    // Typing a year passes through dates such as 0002-03-10.
                    if (chosen >= '1900-01-01' && chosen <= today) {
                        router.get(
                            dashboard.url({
                                query: chosen === today ? {} : { date: chosen },
                            }),
                            {},
                            // Keeps focus while a date is typed digit by digit.
                            { preserveScroll: true, preserveState: true },
                        );
                    }
                }}
            />
        </div>
    );
}

function Calories({ food, day }: { food: Food; day: string }) {
    const { totals, target, balance } = food;

    if (!totals) {
        return (
            <div className="tabular-nums">
                {target && (
                    <>
                        <p className="text-4xl font-bold">
                            {formatFigure(target.calories)}
                        </p>
                        <p className="text-muted-foreground">kcal target</p>
                    </>
                )}
                <p className="text-sm text-muted-foreground">
                    No food logged {day}. Log some to see the day&apos;s totals.
                </p>
            </div>
        );
    }

    return (
        <div className="grid gap-2.5 tabular-nums">
            <div className="flex items-end justify-between gap-3">
                <p>
                    <span className="block text-4xl font-bold">
                        {formatFigure(totals.calories)}
                    </span>
                    <span className="text-muted-foreground">
                        {target
                            ? `of ${formatFigure(target.calories)} kcal eaten`
                            : 'kcal eaten'}
                    </span>
                </p>
                {balance && (
                    <p className="text-right text-sm text-muted-foreground">
                        {balance}
                    </p>
                )}
            </div>
            {target && (
                <Bar
                    value={totals.calories}
                    of={target.calories}
                    className="h-2.5"
                />
            )}
        </div>
    );
}

const macros = [
    { label: 'Protein', key: 'protein' },
    { label: 'Carbs', key: 'carbs' },
    { label: 'Fat', key: 'fat' },
] as const;

function Macros({
    totals,
    target,
}: {
    totals: TargetFiguresData | null;
    target: TargetFiguresData | null;
}) {
    return (
        <dl className="grid grid-cols-3 gap-3.5 tabular-nums">
            {macros.map(({ label, key }) => (
                <div key={key} className="grid min-w-0 content-start gap-1">
                    <dt className="text-sm text-muted-foreground">{label}</dt>
                    <dd>
                        {totals && (
                            <span className="font-semibold">
                                {formatFigure(totals[key])}
                            </span>
                        )}
                        <span className="text-sm text-muted-foreground">
                            {totals && target && ' of '}
                            {target && formatFigure(target[key])} g
                        </span>
                    </dd>
                    {totals && target && (
                        <Bar
                            value={totals[key]}
                            of={target[key]}
                            className="h-1.5"
                        />
                    )}
                </div>
            ))}
        </dl>
    );
}

/** Black or white, never green: a full bar isn't a good or bad sign. The figures beside it say the same in text. */
function Bar({
    value,
    of,
    className,
}: {
    value: number;
    of: number;
    className: string;
}) {
    return (
        <div aria-hidden className="overflow-hidden rounded-full bg-secondary">
            <div
                className={`${className} rounded-full bg-foreground`}
                style={{
                    width: `${of > 0 ? Math.min(100, (value / of) * 100) : 100}%`,
                }}
            />
        </div>
    );
}

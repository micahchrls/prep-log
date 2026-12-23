import type { Food } from '@/components/food-card';
import { FoodEntryForm } from '@/components/food-entry-form';
import { Panel } from '@/components/panel';
import { RowActions } from '@/components/row-actions';
import { formatDate } from '@/lib/dates';
import { destroy } from '@/routes/food-entries';

/** What was eaten on the day shown, to edit or delete. */
export function FoodEntries({ today, food }: { today: string; food: Food }) {
    if (food.entries.length === 0) {
        return null;
    }

    return (
        <Panel aria-labelledby="entries-heading" className="gap-1 pb-2 md:pb-3">
            <h3 id="entries-heading" className="font-semibold">
                Eaten{' '}
                {food.date === today ? 'today' : `on ${formatDate(food.date)}`}
            </h3>
            <ul className="divide-y">
                {food.entries.map((entry) => (
                    <li key={entry.id} className="flex items-center gap-2 py-2">
                        <div className="min-w-0 flex-1 text-sm">
                            <p className="text-base break-words">
                                {entry.name}
                                {entry.isEstimate && (
                                    <span className="text-sm text-muted-foreground">
                                        {' '}
                                        (estimate)
                                    </span>
                                )}
                            </p>
                            <p className="text-muted-foreground tabular-nums">
                                {entry.calories} kcal, {entry.protein} g
                                protein, {entry.carbs} g carbs, {entry.fat} g
                                fat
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
        </Panel>
    );
}

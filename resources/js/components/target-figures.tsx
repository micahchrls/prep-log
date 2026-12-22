import { formatWhole } from '@/lib/goals';

export type TargetFiguresData = {
    calories: number;
    protein: number;
    carbs: number;
    fat: number;
};

/** A daily target: calories first, then the macros they come from. */
export function TargetFigures({ target }: { target: TargetFiguresData }) {
    return (
        <dl className="flex flex-wrap items-baseline gap-x-5 gap-y-1 tabular-nums">
            <div className="flex w-full items-baseline gap-1.5">
                <dt className="sr-only">Calories</dt>
                <dd className="text-2xl font-semibold">
                    {formatWhole(target.calories)}
                </dd>
                <span aria-hidden className="text-sm text-muted-foreground">
                    kcal
                </span>
            </div>
            {[
                { label: 'protein', grams: target.protein },
                { label: 'carbs', grams: target.carbs },
                { label: 'fat', grams: target.fat },
            ].map((macro) => (
                <div
                    key={macro.label}
                    className="flex flex-row-reverse items-baseline gap-1.5 text-sm"
                >
                    <dt className="text-muted-foreground">{macro.label}</dt>
                    <dd className="font-medium">{macro.grams} g</dd>
                </div>
            ))}
        </dl>
    );
}

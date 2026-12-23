import { formatChange, formatWhole } from '@/lib/goals';

export type CheckInResultName =
    | 'switch_goal'
    | 'too_early'
    | 'needs_data'
    | 'off_target'
    | 'raise'
    | 'lower'
    | 'at_floor'
    | 'review_training'
    | 'keep';

export const resultNames: Record<CheckInResultName, string> = {
    switch_goal: 'Switch to maintenance',
    too_early: 'Too early to judge',
    needs_data: 'More weigh-ins needed',
    off_target: 'Not enough days on target',
    raise: 'Eat a little more',
    lower: 'Eat a little less',
    at_floor: 'Already at the lowest target',
    review_training: 'No progress to see',
    keep: 'Keep your target',
};

/** What a saved check-in used. A missing average had too few weigh-ins. */
export type CheckInFigures = {
    startingWeightKg: number;
    lastWeekKg: number | null;
    weekBeforeKg: number | null;
    thirdWeekKg: number | null;
    weeklyRate: number | null;
    bmi: number | null;
    /** Missing from check-ins saved before the waist counted. */
    waistChangeCm?: number | null;
    daysOnTarget: number;
    target: { calories: number; protein: number };
    lifts: { name: string; weeklyBests: (number | null)[] }[];
};

export function Reasons({ reasons }: { reasons: string[] }) {
    return (
        <ul className="list-disc space-y-1 pl-5 text-sm">
            {reasons.map((reason) => (
                <li key={reason}>{reason}</li>
            ))}
        </ul>
    );
}

const kilograms = (kg: number | null) =>
    kg === null ? 'too few weigh-ins' : `${kg.toFixed(1)} kg`;

/** The figures behind a result, folded away. */
export function FiguresUsed({ figures }: { figures: CheckInFigures }) {
    const rows = [
        ['Average weight, last week', kilograms(figures.lastWeekKg)],
        ['The week before', kilograms(figures.weekBeforeKg)],
        ['Two weeks before', kilograms(figures.thirdWeekKg)],
        [
            'Weekly rate',
            figures.weeklyRate === null
                ? 'unknown'
                : formatChange(figures.weeklyRate),
        ],
        ['BMI', figures.bmi === null ? 'unknown' : figures.bmi.toFixed(1)],
        ['Weight when the goal started', kilograms(figures.startingWeightKg)],
        ...(figures.waistChangeCm === null ||
        figures.waistChangeCm === undefined
            ? []
            : [
                  [
                      'Waist, compared with two weeks earlier',
                      `${figures.waistChangeCm > 0 ? '+' : ''}${figures.waistChangeCm.toFixed(1)} cm`,
                  ],
              ]),
        ['Days on target', `${figures.daysOnTarget} of 7`],
        [
            'Target at the time',
            `${formatWhole(figures.target.calories)} kcal, ${figures.target.protein} g protein`,
        ],
        ...figures.lifts.map((lift) => [
            `${lift.name}, best e1RM by week, latest first`,
            lift.weeklyBests
                .map((kg) => (kg === null ? 'none' : `${kg.toFixed(1)} kg`))
                .join(', '),
        ]),
    ];

    return (
        <details className="text-sm">
            <summary className="w-fit cursor-pointer rounded-sm py-3 font-medium text-primary underline-offset-4 outline-none hover:underline focus-visible:ring-[3px] focus-visible:ring-ring">
                Figures used
            </summary>
            <dl className="mt-2 divide-y rounded-md border bg-card tabular-nums">
                {rows.map(([label, value]) => (
                    <div
                        key={label}
                        className="flex justify-between gap-4 px-3 py-1.5"
                    >
                        <dt className="text-muted-foreground">{label}</dt>
                        <dd className="text-right">{value}</dd>
                    </div>
                ))}
            </dl>
        </details>
    );
}

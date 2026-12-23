import { formatWhole, goalNames } from '@/lib/goals';
import type { GoalType } from '@/lib/goals';

export type Workings = {
    weightKg: number;
    restingCalories: number;
    activityFactor: number;
    maintenanceCalories: number;
    /** Missing on targets saved before maintenance could come from logs. */
    formulaCalories?: number;
    maintenanceFrom?: 'logs' | 'formula';
    /** These three only come with maintenance from logs. */
    averageCalories?: number;
    weightChangeKg?: number;
    maintenanceLimited?: boolean;
    caloriesChange: number;
    calorieFloor: number;
    raisedToFloor: boolean;
    /** Missing on targets saved before cuts had a limit. */
    cutLimit?: number;
    raisedToCutLimit?: boolean;
    proteinPerKg: number;
    referenceWeightKg: number;
};

function describeChange(kg: number): string {
    if (kg === 0) {
        return 'did not change';
    }

    return `${kg < 0 ? 'fell' : 'rose'} by ${Math.abs(kg)} kg`;
}

/** The steps from body details to a starting target. */
export function TargetWorkings({
    goal,
    workings,
}: {
    goal: GoalType;
    workings: Workings;
}) {
    const change = workings.caloriesChange;

    return (
        <details className="text-sm">
            <summary className="w-fit cursor-pointer rounded-sm py-3 font-medium text-primary underline-offset-4 outline-none hover:underline focus-visible:ring-[3px] focus-visible:ring-ring">
                How this was worked out
            </summary>
            <ol className="mt-2 list-decimal space-y-1.5 pl-5 text-muted-foreground">
                <li>
                    At rest you burn about{' '}
                    {formatWhole(workings.restingCalories)} kcal a day at{' '}
                    {workings.weightKg} kg, by the Mifflin-St Jeor formula.
                </li>
                <li>
                    Times {workings.activityFactor} for your activity gives
                    about{' '}
                    {formatWhole(
                        workings.formulaCalories ??
                            workings.maintenanceCalories,
                    )}{' '}
                    kcal to hold your weight.
                    {workings.maintenanceFrom !== 'logs' &&
                        ' Your own logs would replace this estimate, but they need calories on 10 of the last 14 days and 3 weigh-ins in each of those weeks.'}
                </li>
                {workings.maintenanceFrom === 'logs' && (
                    <li>
                        Your own logs replace that estimate. Over the last 14
                        days you averaged{' '}
                        {formatWhole(workings.averageCalories ?? 0)} kcal and
                        your weekly average weight{' '}
                        {describeChange(workings.weightChangeKg ?? 0)}, so it
                        takes about {formatWhole(workings.maintenanceCalories)}{' '}
                        kcal to hold your weight.
                        {workings.maintenanceLimited &&
                            ' This is as far from the formula as Prep Log goes.'}
                    </li>
                )}
                <li>
                    {goalNames[goal]}:{' '}
                    {change === 0
                        ? 'no change'
                        : `${Math.abs(change)}% ${change < 0 ? 'less' : 'more'}`}
                    , about{' '}
                    {formatWhole(
                        (workings.maintenanceCalories * (100 + change)) / 100,
                    )}{' '}
                    kcal.
                    {workings.raisedToFloor &&
                        ` That is below the lowest target Prep Log sets, so it was raised to ${formatWhole(workings.calorieFloor)} kcal.`}
                    {workings.raisedToCutLimit &&
                        ` That is more than 30% below what the formula gives, so it was raised to ${formatWhole(workings.cutLimit ?? 0)} kcal, the lowest Prep Log sets for a cut.`}
                </li>
                <li>
                    Protein starts at {workings.proteinPerKg} g per kg of{' '}
                    {workings.referenceWeightKg} kg
                    {workings.referenceWeightKg < workings.weightKg &&
                        ', your weight at a BMI of 30'}
                    . Fat starts at 25% of calories. Carbs take the rest.
                </li>
                <li>
                    If that leaves under 100 g of carbs, fat and then protein
                    give way, each down to a minimum. Grams are rounded, so the
                    calories can end a little higher.
                </li>
            </ol>
        </details>
    );
}

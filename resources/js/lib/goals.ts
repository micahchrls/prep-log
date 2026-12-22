export type GoalType = 'cut' | 'bulk' | 'recomp' | 'maintenance' | 'strength';

export const goalNames: Record<GoalType, string> = {
    cut: 'Cut',
    bulk: 'Bulk',
    recomp: 'Recomp',
    maintenance: 'Maintenance',
    strength: 'Strength',
};

export const goalAims: Record<GoalType, string> = {
    cut: 'Lose fat at a controlled rate and keep your strength.',
    bulk: 'Gain weight slowly to build muscle.',
    recomp: 'Hold your weight while your waist shrinks or your lifts improve.',
    maintenance: 'Hold your weight within a range.',
    strength:
        'Get stronger on your key lifts, with weight steady or rising slightly.',
};

const whole = new Intl.NumberFormat('en-GB', { maximumFractionDigits: 0 });

/** 2,234 */
export function formatWhole(value: number): string {
    return whole.format(value);
}

const oneDecimal = new Intl.NumberFormat('en-GB', { maximumFractionDigits: 1 });

/** 1,234.5 */
export function formatFigure(value: number): string {
    return oneDecimal.format(value);
}

/** −0.42%, +0.3% or 0% */
export function formatChange(percent: number): string {
    return `${change.format(percent)}%`;
}

const change = new Intl.NumberFormat('en-GB', {
    maximumFractionDigits: 2,
    signDisplay: 'exceptZero',
});

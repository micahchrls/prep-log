import { DotsAndLineChart } from '@/components/dots-and-line-chart';

export type WeightPoint = {
    id: number;
    date: string;
    weightKg: number;
    average: number;
};

/** Weigh-ins as dots, their 7-day average as a line. */
export function WeightChart({ points }: { points: WeightPoint[] }) {
    return (
        <DotsAndLineChart
            points={points.map(({ date, weightKg, average }) => ({
                date,
                dot: weightKg,
                line: average,
            }))}
            dotName="Weigh-in"
            lineName="7-day average"
            formatDot={(kg) => `${kg} kg`}
            formatLine={(kg) => `${kg.toFixed(1)} kg`}
            lineColor="var(--chart-1)"
            domain={[
                (min) => Math.floor(min - 0.5),
                (max) => Math.ceil(max + 0.5),
            ]}
        />
    );
}

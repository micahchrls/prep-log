import {
    CartesianGrid,
    Line,
    LineChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { formatTick, formatTimestamp, toTimestamp } from '@/lib/dates';

export type WeightPoint = {
    id: number;
    date: string;
    weightKg: number;
    average: number;
};

/** Weigh-ins as dots, their 7-day average as a line. */
export function WeightChart({ points }: { points: WeightPoint[] }) {
    return (
        <ResponsiveContainer width="100%" height="100%">
            <LineChart
                accessibilityLayer={false}
                data={points.map((point) => ({
                    ...point,
                    time: toTimestamp(point.date),
                }))}
                margin={{ top: 8, right: 12, bottom: 0, left: 0 }}
            >
                <CartesianGrid vertical={false} stroke="var(--border)" />
                <XAxis
                    dataKey="time"
                    type="number"
                    scale="time"
                    domain={['dataMin', 'dataMax']}
                    tickFormatter={formatTick}
                    tick={{ fill: 'var(--muted-foreground)' }}
                    stroke="var(--border)"
                    tickLine={false}
                    minTickGap={24}
                />
                <YAxis
                    domain={[
                        (min: number) => Math.floor(min - 0.5),
                        (max: number) => Math.ceil(max + 0.5),
                    ]}
                    allowDecimals={false}
                    tick={{ fill: 'var(--muted-foreground)' }}
                    axisLine={false}
                    tickLine={false}
                    width={36}
                />
                <Tooltip
                    labelFormatter={(time) => formatTimestamp(Number(time))}
                    formatter={(value, name) => [
                        name === '7-day average'
                            ? `${Number(value).toFixed(1)} kg`
                            : `${Number(value)} kg`,
                        name,
                    ]}
                    contentStyle={{
                        background: 'var(--popover)',
                        borderColor: 'var(--border)',
                        borderRadius: 'var(--radius-md)',
                    }}
                    itemStyle={{ color: 'var(--popover-foreground)' }}
                    cursor={{ stroke: 'var(--border)' }}
                />
                <Line
                    dataKey="weightKg"
                    name="Weigh-in"
                    stroke="none"
                    dot={{
                        r: 4,
                        fill: 'var(--muted-foreground)',
                        fillOpacity: 0.55,
                        stroke: 'var(--background)',
                        strokeWidth: 1,
                    }}
                    activeDot={{ r: 5, fill: 'var(--muted-foreground)' }}
                    isAnimationActive={false}
                />
                <Line
                    dataKey="average"
                    name="7-day average"
                    type="linear"
                    stroke="var(--chart-1)"
                    strokeWidth={2}
                    dot={points.length === 1}
                    isAnimationActive={false}
                />
            </LineChart>
        </ResponsiveContainer>
    );
}

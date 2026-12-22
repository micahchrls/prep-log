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

export type DotsAndLinePoint = {
    date: string;
    dot: number;
    /** Null where the line has a gap. */
    line: number | null;
};

/** A line needs two values in a row, so one without a neighbour gets a mark of its own. */
function standsAlone(points: DotsAndLinePoint[], index: number): boolean {
    return (
        points[index]?.line != null &&
        points[index - 1]?.line == null &&
        points[index + 1]?.line == null
    );
}

/** Daily values as dots with a line to read them against, over time. */
export function DotsAndLineChart({
    points,
    dotName,
    lineName,
    formatDot,
    formatLine,
    lineColor,
    stepped = false,
    domain,
}: {
    points: DotsAndLinePoint[];
    dotName: string;
    lineName?: string;
    formatDot: (value: number) => string;
    formatLine: (value: number) => string;
    lineColor: string;
    /** For a value that holds until it changes, such as a target. */
    stepped?: boolean;
    domain: [(min: number) => number, (max: number) => number];
}) {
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
                    domain={domain}
                    allowDecimals={false}
                    tick={{ fill: 'var(--muted-foreground)' }}
                    axisLine={false}
                    tickLine={false}
                    width={36}
                />
                <Tooltip
                    labelFormatter={(time) => formatTimestamp(Number(time))}
                    formatter={(value, name) => [
                        name === lineName
                            ? formatLine(Number(value))
                            : formatDot(Number(value)),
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
                    dataKey="dot"
                    name={dotName}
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
                {lineName && (
                    <Line
                        dataKey="line"
                        name={lineName}
                        type={stepped ? 'stepAfter' : 'linear'}
                        stroke={lineColor}
                        strokeWidth={2}
                        dot={({ key, cx, cy, index }) =>
                            standsAlone(points, index) ? (
                                <circle
                                    key={key}
                                    cx={cx}
                                    cy={cy}
                                    r={3}
                                    fill={lineColor}
                                />
                            ) : (
                                <g key={key} />
                            )
                        }
                        isAnimationActive={false}
                    />
                )}
            </LineChart>
        </ResponsiveContainer>
    );
}

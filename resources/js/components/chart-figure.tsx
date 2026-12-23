import type { ReactNode } from 'react';
import { Folded } from '@/components/folded';
import { cn } from '@/lib/utils';

/**
 * A chart with a table of the same values. The chart is hidden from screen readers and holds
 * nothing to focus, so the table must carry every value the chart shows.
 */
export function ChartFigure({
    title,
    summary,
    legend = [],
    chart,
    table,
    tableLabel,
}: {
    title: string;
    /** What the chart shows, in one sentence. */
    summary?: string | null;
    legend?: { label: string; mark: ReactNode }[];
    chart: ReactNode;
    table: ReactNode;
    /** Folds the table away behind this label. */
    tableLabel?: string;
}) {
    return (
        <figure className="grid min-w-0 gap-3">
            {summary ? (
                <figcaption>
                    <span className="block text-sm text-muted-foreground">
                        {title}
                    </span>
                    <h3 className="text-xl font-semibold">{summary}</h3>
                </figcaption>
            ) : (
                <figcaption className="font-medium">{title}</figcaption>
            )}
            {legend.length > 1 && (
                <ul
                    aria-hidden
                    className="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground"
                >
                    {legend.map((item) => (
                        <li
                            key={item.label}
                            className="flex items-center gap-2"
                        >
                            {item.mark}
                            {item.label}
                        </li>
                    ))}
                </ul>
            )}
            <div aria-hidden className="h-56 min-w-0 text-xs md:h-72">
                {chart}
            </div>
            {tableLabel ? <Folded label={tableLabel}>{table}</Folded> : table}
        </figure>
    );
}

/** Legend marks, matching how the series is drawn. */
export function DotMark({ className }: { className: string }) {
    return <span className={cn('size-2 rounded-full', className)} />;
}

export function LineMark({ className }: { className: string }) {
    return <span className={cn('h-0.5 w-4 rounded-full', className)} />;
}

export type Column<Row> = {
    label: string;
    value: (row: Row) => ReactNode;
    /** Numbers line up on the right; text stays on the left. */
    numeric?: boolean;
    /** For a column of buttons, whose heading only screen readers need. */
    hideLabel?: boolean;
};

/** A scrolling text table. The first column names the row. */
export function DataTable<Row>({
    caption,
    columns,
    rows,
    rowKey,
}: {
    caption: string;
    columns: Column<Row>[];
    rows: Row[];
    rowKey: (row: Row) => string | number;
}) {
    return (
        <div
            // Lets keyboard users scroll it.
            tabIndex={0}
            role="region"
            aria-label={caption}
            className="max-h-80 overflow-auto rounded-md border bg-card outline-none focus-visible:ring-[3px] focus-visible:ring-ring"
        >
            <table className="w-full text-sm tabular-nums">
                <caption className="sr-only">{caption}</caption>
                <thead className="sticky top-0 bg-card">
                    <tr className="border-b">
                        {columns.map((column) => (
                            <th
                                key={column.label}
                                scope="col"
                                className={cn(
                                    'px-1.5 py-2 text-left font-medium text-muted-foreground first:pl-3 sm:px-3',
                                    column.numeric && 'text-right',
                                )}
                            >
                                <span
                                    className={cn(
                                        column.hideLabel && 'sr-only',
                                    )}
                                >
                                    {column.label}
                                </span>
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row) => (
                        <tr
                            key={rowKey(row)}
                            className="border-b last:border-b-0"
                        >
                            {columns.map((column, index) => {
                                const className = cn(
                                    'px-1.5 py-1.5 text-left font-normal first:pl-3 sm:px-3 sm:whitespace-nowrap',
                                    column.numeric && 'text-right',
                                );

                                return index === 0 ? (
                                    <th
                                        key={column.label}
                                        scope="row"
                                        className={className}
                                    >
                                        {column.value(row)}
                                    </th>
                                ) : (
                                    <td
                                        key={column.label}
                                        className={className}
                                    >
                                        {column.value(row)}
                                    </td>
                                );
                            })}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

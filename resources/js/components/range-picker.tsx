import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import { trends } from '@/routes';

export type Range = '4w' | '12w' | 'all';

const ranges: { value: Range; label: string }[] = [
    { value: '4w', label: '4 weeks' },
    { value: '12w', label: '12 weeks' },
    { value: 'all', label: 'All time' },
];

/** Chooses how far back every chart on Trends goes. */
export function RangePicker({ current }: { current: Range }) {
    return (
        <nav aria-label="Time range" className="grid grid-cols-3 gap-1">
            {ranges.map((range) => (
                <Link
                    key={range.value}
                    href={trends({ query: { range: range.value } })}
                    preserveScroll
                    aria-current={range.value === current ? 'true' : undefined}
                    className={cn(
                        'flex h-9 items-center justify-center rounded-md text-sm font-medium text-muted-foreground outline-none hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50',
                        range.value === current && 'bg-accent text-foreground',
                    )}
                >
                    {range.label}
                </Link>
            ))}
        </nav>
    );
}

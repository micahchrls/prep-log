import { LinkTabs } from '@/components/link-tabs';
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
        <LinkTabs
            label="Time range"
            tabs={ranges.map((range) => ({
                title: range.label,
                href: trends({ query: { range: range.value } }),
                isCurrent: range.value === current,
            }))}
        />
    );
}

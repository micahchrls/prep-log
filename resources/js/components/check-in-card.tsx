import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { resultNames } from '@/components/check-in-result';
import type { CheckInResultName } from '@/components/check-in-result';
import { formatDate } from '@/lib/dates';
import { formatWhole } from '@/lib/goals';
import { checkIn as checkInPage } from '@/routes';

export type NextCheckIn = {
    state: 'suggestion' | 'ready' | 'waiting';
    /** The first day the next one can be judged. */
    nextOn: string;
    /** The last judged one, with the calories it suggested, if any and if they are still safe to accept. */
    latest: {
        date: string;
        result: CheckInResultName;
        calories: number | null;
    } | null;
};

/** What the check-in needs next, linked to the Check-in screen. */
export function CheckInCard({ checkIn }: { checkIn: NextCheckIn }) {
    const { title, detail } = describe(checkIn);

    return (
        <Link
            href={checkInPage()}
            className="flex min-h-11 items-center justify-between gap-3 rounded-2xl border bg-card px-4.5 py-3 outline-none hover:border-input focus-visible:ring-[3px] focus-visible:ring-ring md:px-6"
        >
            <span className="min-w-0">
                <span className="block font-semibold">{title}</span>
                <span className="block text-sm text-muted-foreground">
                    {detail}
                </span>
            </span>
            <ChevronRight
                aria-hidden
                className="size-5 shrink-0 text-muted-foreground"
            />
        </Link>
    );
}

function describe({ state, nextOn, latest }: NextCheckIn): {
    title: string;
    detail: string;
} {
    if (state === 'suggestion') {
        return {
            title: 'A suggestion is waiting',
            detail: latest?.calories
                ? `${formatWhole(latest.calories)} kcal a day. Accept or reject it.`
                : 'Open the check-in to decide.',
        };
    }

    if (state === 'ready') {
        return {
            title: 'Your check-in is ready',
            detail: 'Find out whether your target still fits.',
        };
    }

    return {
        title: `Next check-in: ${formatDate(nextOn)}`,
        detail: latest
            ? `Last one, ${formatDate(latest.date)}: ${resultNames[latest.result].toLowerCase()}`
            : 'Keep logging your weight and food until then.',
    };
}

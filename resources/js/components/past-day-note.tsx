import { Link } from '@inertiajs/react';

/** Says that a past day is shown, with the way back. */
export function PastDayNote({ todayUrl }: { todayUrl: string }) {
    return (
        <p className="flex min-h-11 flex-wrap items-center justify-between gap-x-3 rounded-md bg-muted px-3 text-sm">
            You&apos;re looking at a past day.
            <Link
                href={todayUrl}
                preserveScroll
                className="flex min-h-11 items-center font-medium text-primary underline underline-offset-4"
            >
                Back to today
            </Link>
        </p>
    );
}

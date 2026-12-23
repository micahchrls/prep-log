import { Link } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

/** Links that switch between views of one screen, side by side in equal widths. */
export function LinkTabs({
    label,
    tabs,
}: {
    /** What the links choose, for screen readers. */
    label: string;
    tabs: {
        title: string;
        href: ComponentProps<typeof Link>['href'];
        isCurrent: boolean;
    }[];
}) {
    return (
        <nav
            aria-label={label}
            className="grid auto-cols-fr grid-flow-col gap-1"
        >
            {tabs.map((tab) => (
                <Link
                    key={tab.title}
                    href={tab.href}
                    preserveScroll
                    aria-current={tab.isCurrent ? 'true' : undefined}
                    className={cn(
                        'flex h-11 items-center justify-center rounded-md text-sm font-medium text-muted-foreground outline-none hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring',
                        tab.isCurrent && 'bg-accent text-primary',
                    )}
                >
                    {tab.title}
                </Link>
            ))}
        </nav>
    );
}

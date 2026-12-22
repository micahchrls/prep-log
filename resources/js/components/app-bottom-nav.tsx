import { Link } from '@inertiajs/react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { mainNavItems } from '@/lib/navigation';
import { cn } from '@/lib/utils';

/** One-tap access to the main screens on phones; the sidebar covers wider screens. */
export function AppBottomNav() {
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <nav
            aria-label="Main screens"
            className="fixed inset-x-0 bottom-0 z-20 border-t bg-background pb-[env(safe-area-inset-bottom)] md:hidden"
        >
            <ul className="grid h-16 grid-cols-5">
                {mainNavItems.map((item) => {
                    const isCurrent = isCurrentUrl(item.href);

                    return (
                        <li key={item.title}>
                            <Link
                                href={item.href}
                                aria-current={isCurrent ? 'page' : undefined}
                                className={cn(
                                    'flex h-full flex-col items-center justify-center gap-1 text-xs font-medium text-muted-foreground outline-none focus-visible:bg-accent',
                                    isCurrent && 'text-foreground',
                                )}
                            >
                                {item.icon && (
                                    <item.icon
                                        aria-hidden
                                        className="size-5"
                                        strokeWidth={isCurrent ? 2.5 : 2}
                                    />
                                )}
                                {item.title}
                            </Link>
                        </li>
                    );
                })}
            </ul>
        </nav>
    );
}

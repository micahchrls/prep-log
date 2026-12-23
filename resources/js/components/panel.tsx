import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

/** A card that holds one part of a screen. */
export function Panel({ className, ...props }: ComponentProps<'section'>) {
    return (
        <section
            className={cn(
                'grid min-w-0 content-start gap-4 rounded-2xl border bg-card p-4.5 md:p-6',
                className,
            )}
            {...props}
        />
    );
}

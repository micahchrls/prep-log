import type { ReactNode } from 'react';

/** Something folded away behind a label that says what it holds. */
export function Folded({
    label,
    children,
}: {
    label: string;
    children: ReactNode;
}) {
    return (
        <details className="min-w-0 text-sm">
            <summary className="w-fit cursor-pointer rounded-sm py-3 font-medium text-primary underline-offset-4 outline-none hover:underline focus-visible:ring-[3px] focus-visible:ring-ring">
                {label}
            </summary>
            {children}
        </details>
    );
}

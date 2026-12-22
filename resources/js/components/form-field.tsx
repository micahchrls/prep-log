import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';

/** A labelled control with optional help and its validation error. */
export function FormField({
    id,
    label,
    help,
    error,
    className = '',
    children,
}: {
    id: string;
    label: string;
    help?: string;
    error?: string;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={`grid content-start gap-2 ${className}`}>
            <Label htmlFor={id}>{label}</Label>
            {children}
            {help && <p className="text-sm text-muted-foreground">{help}</p>}
            <InputError message={error} role="alert" />
        </div>
    );
}

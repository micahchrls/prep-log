import type { ReactNode } from 'react';
import { FormField } from '@/components/form-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

/** The text box that had focus is gone. Defined out here because React calls a new function on every change. */
const focusOnce = (heading: HTMLElement | null) => heading?.focus();

/** What every draft has around its lines: a title, the date and the buttons. */
export function DraftFrame({
    note,
    today,
    date,
    onDateChange,
    errors,
    saveLabel,
    canSave,
    processing,
    onSave,
    onDiscard,
    children,
}: {
    note: string;
    today: string;
    date: string;
    onDateChange: (date: string) => void;
    errors: Record<string, string | undefined>;
    saveLabel: string;
    canSave: boolean;
    processing: boolean;
    onSave: () => void;
    onDiscard: () => void;
    children: ReactNode;
}) {
    return (
        <form
            aria-labelledby="draft-title"
            className="grid gap-4"
            onSubmit={(event) => {
                event.preventDefault();
                onSave();
            }}
        >
            <div className="grid gap-1">
                <h4
                    id="draft-title"
                    tabIndex={-1}
                    ref={focusOnce}
                    className="text-sm font-medium outline-none"
                >
                    Check this draft
                </h4>
                <p className="text-sm text-muted-foreground">{note}</p>
            </div>
            {children}
            <InputError message={errors.lines} role="alert" />
            <FormField id="draft-date" label="Date" error={errors.date}>
                <Input
                    id="draft-date"
                    type="date"
                    max={today}
                    required
                    value={date}
                    onChange={(event) => onDateChange(event.target.value)}
                />
            </FormField>
            <div className="grid grid-cols-2 gap-2">
                <Button disabled={processing || !canSave}>{saveLabel}</Button>
                <Button
                    type="button"
                    variant="outline"
                    disabled={processing}
                    onClick={onDiscard}
                >
                    Discard draft
                </Button>
            </div>
        </form>
    );
}

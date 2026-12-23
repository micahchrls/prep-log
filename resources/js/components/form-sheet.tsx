import { useState } from 'react';
import type { ReactNode } from 'react';
import {
    Dialog,
    DialogContent,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { SheetContent } from '@/components/ui/sheet';
import { useIsMobile } from '@/hooks/use-mobile';

/** A form behind a button: in a sheet from the bottom on a phone, in a dialog on a wider screen. */
export function FormSheet({
    title,
    trigger,
    children,
}: {
    title: string;
    /** The button that opens it, which gets the focus back afterwards. */
    trigger: ReactNode;
    children: (close: () => void) => ReactNode;
}) {
    const isMobile = useIsMobile();
    const [open, setOpen] = useState(false);
    // Chosen on opening, so that turning the phone doesn't clear what was typed.
    const [asSheet, setAsSheet] = useState(false);

    const content = {
        'aria-describedby': undefined,
        // A stray tap must not lose what was typed. Escape and Close still work.
        onInteractOutside: (event: Event) => event.preventDefault(),
        children: (
            <>
                <DialogTitle>{title}</DialogTitle>
                {children(() => setOpen(false))}
            </>
        ),
    };

    return (
        // Sheet and Dialog are the same Radix dialog, drawn differently.
        <Dialog
            open={open}
            onOpenChange={(isOpen) => {
                if (isOpen) {
                    setAsSheet(isMobile);
                }

                setOpen(isOpen);
            }}
        >
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            {asSheet ? (
                <SheetContent
                    side="bottom"
                    className="max-h-[92svh] overflow-y-auto rounded-t-2xl p-4.5 pb-[calc(1.5rem+env(safe-area-inset-bottom))]"
                    {...content}
                />
            ) : (
                <DialogContent {...content} />
            )}
        </Dialog>
    );
}

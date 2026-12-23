import { router } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';

/** Edit and delete buttons for one entry. Deleting asks first. */
export function RowActions({
    name,
    deleteUrl,
    editForm,
}: {
    /** What the entry is, such as "weigh-in on 10 Mar 2026". */
    name: string;
    deleteUrl: string;
    /** Left out for something that can only be deleted. */
    editForm?: (close: () => void) => ReactNode;
}) {
    const [open, setOpen] = useState<'edit' | 'delete' | null>(null);
    const [deleting, setDeleting] = useState(false);
    const close = () => setOpen(null);

    return (
        <div className="flex justify-end gap-2">
            {editForm && (
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label={`Edit ${name}`}
                    onClick={() => setOpen('edit')}
                >
                    <Pencil aria-hidden />
                </Button>
            )}
            <Button
                variant="ghost"
                size="icon"
                aria-label={`Delete ${name}`}
                onClick={() => setOpen('delete')}
            >
                <Trash2 aria-hidden />
            </Button>

            <Dialog
                open={open !== null}
                onOpenChange={(isOpen) => !isOpen && close()}
            >
                <DialogContent
                    aria-describedby={
                        open === 'edit' ? undefined : 'delete-description'
                    }
                >
                    {open === 'edit' && editForm && (
                        <>
                            <DialogTitle>Edit {name}</DialogTitle>
                            {editForm(close)}
                        </>
                    )}
                    {open === 'delete' && (
                        <>
                            <DialogTitle>Delete {name}?</DialogTitle>
                            <DialogDescription id="delete-description">
                                This can&apos;t be undone.
                            </DialogDescription>
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button variant="secondary">Keep it</Button>
                                </DialogClose>
                                <Button
                                    variant="destructive"
                                    disabled={deleting}
                                    onClick={() =>
                                        router.delete(deleteUrl, {
                                            preserveScroll: true,
                                            onStart: () => setDeleting(true),
                                            onFinish: () => {
                                                setDeleting(false);
                                                close();
                                            },
                                        })
                                    }
                                >
                                    Delete
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </DialogContent>
            </Dialog>
        </div>
    );
}

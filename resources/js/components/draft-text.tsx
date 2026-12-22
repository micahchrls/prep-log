import { useHttp } from '@inertiajs/react';
import { Sparkles } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { FormField } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

/**
 * A text box the coach turns into a draft. It keeps the text until the draft is saved, so nothing has to be typed
 * twice.
 */
export function DraftText<TDraft>({
    id,
    label,
    placeholder,
    url,
    children,
}: {
    id: string;
    label: string;
    placeholder: string;
    url: string;
    /** Shows the draft. `onDone` clears the draft, and the text too once it is saved. */
    children: (draft: TDraft, onDone: (saved: boolean) => void) => ReactNode;
}) {
    const request = useHttp<{ text: string }, TDraft>({ text: '' });
    const [draft, setDraft] = useState<TDraft | null>(null);

    if (draft) {
        return (
            <div className="grid gap-4">
                <p className="text-sm break-words whitespace-pre-wrap text-muted-foreground">
                    {request.data.text}
                </p>
                {children(draft, (saved) => {
                    setDraft(null);

                    if (saved) {
                        request.setData('text', '');
                    }
                })}
            </div>
        );
    }

    return (
        <form
            className="grid gap-3"
            onSubmit={(event) => {
                event.preventDefault();
                request.clearErrors();
                request
                    .post(url, { onSuccess: setDraft })
                    // Refusals arrive as validation errors. This is everything else.
                    .catch(() =>
                        request.setError(
                            'text',
                            'That didn’t work. Check your connection and try again.',
                        ),
                    );
            }}
        >
            <FormField id={id} label={label} error={request.errors.text}>
                <textarea
                    id={id}
                    rows={3}
                    maxLength={2000}
                    required
                    readOnly={request.processing}
                    placeholder={placeholder}
                    value={request.data.text}
                    onChange={(event) =>
                        request.setData('text', event.target.value)
                    }
                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
                />
            </FormField>
            <Button disabled={request.processing}>
                {request.processing ? <Spinner /> : <Sparkles aria-hidden />}
                {request.processing ? 'Making a draft…' : 'Make a draft'}
            </Button>
        </form>
    );
}

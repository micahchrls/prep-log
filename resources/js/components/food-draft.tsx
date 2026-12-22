import { useForm } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { DraftText } from '@/components/draft-text';
import { figures } from '@/components/food-entry-form';
import { FormField } from '@/components/form-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { save, store } from '@/routes/food-drafts';

type Line = {
    name: string;
    calories: number | string;
    protein: number | string;
    carbs: number | string;
    fat: number | string;
};

type Draft = { date: string | null; lines: Line[] };

/** The text box that had focus is gone. Defined out here because React calls a new function on every change. */
const focusOnce = (heading: HTMLElement | null) => heading?.focus();

/** Typed food that becomes entries once the person has checked it. */
export function FoodDraft({ today, date }: { today: string; date: string }) {
    return (
        <DraftText<Draft>
            id="food-text"
            label="Describe what you ate"
            placeholder="Two eggs on toast and a flat white"
            url={store.url()}
        >
            {(draft, onDone) => (
                <DraftForm
                    today={today}
                    date={draft.date ?? date}
                    lines={draft.lines}
                    onDone={onDone}
                />
            )}
        </DraftText>
    );
}

function DraftForm({
    today,
    date,
    lines,
    onDone,
}: {
    today: string;
    date: string;
    lines: Line[];
    onDone: (saved: boolean) => void;
}) {
    const form = useForm({ date, lines });
    // Errors of single lines have keys such as "lines.0.calories".
    const errors = form.errors as Record<string, string | undefined>;

    const change = (index: number, field: keyof Line, value: string) =>
        form.setData(
            'lines',
            form.data.lines.map((line, position) =>
                position === index ? { ...line, [field]: value } : line,
            ),
        );

    const remove = (index: number) => {
        form.clearErrors();
        form.setData(
            'lines',
            form.data.lines.filter((_, position) => position !== index),
        );
    };

    const count = form.data.lines.length;

    return (
        <form
            aria-labelledby="food-draft-title"
            className="grid gap-4"
            onSubmit={(event) => {
                event.preventDefault();
                form.post(save.url(), {
                    preserveScroll: true,
                    onSuccess: () => onDone(true),
                });
            }}
        >
            <div className="grid gap-1">
                <h4
                    id="food-draft-title"
                    tabIndex={-1}
                    ref={focusOnce}
                    className="text-sm font-medium outline-none"
                >
                    Check this draft
                </h4>
                <p className="text-sm text-muted-foreground">
                    The figures are estimates. Nothing is saved yet.
                </p>
            </div>
            {form.data.lines.map((line, index) => (
                <fieldset
                    key={index}
                    className="grid gap-3 rounded-md border p-3"
                >
                    <legend className="sr-only">
                        Food {index + 1} of {count}
                    </legend>
                    <div className="flex items-end gap-2">
                        <FormField
                            id={`draft-${index}-name`}
                            label="Food (estimate)"
                            error={errors[`lines.${index}.name`]}
                            className="flex-1"
                        >
                            <Input
                                id={`draft-${index}-name`}
                                value={line.name}
                                maxLength={120}
                                required
                                autoComplete="off"
                                onChange={(event) =>
                                    change(index, 'name', event.target.value)
                                }
                            />
                        </FormField>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-label={`Remove ${line.name || 'this food'}`}
                            onClick={() => remove(index)}
                        >
                            <Trash2 aria-hidden />
                        </Button>
                    </div>
                    <div className="grid grid-cols-2 gap-3">
                        {figures.map((figure) => (
                            <FormField
                                key={figure.name}
                                id={`draft-${index}-${figure.name}`}
                                label={figure.label}
                                error={errors[`lines.${index}.${figure.name}`]}
                            >
                                <Input
                                    id={`draft-${index}-${figure.name}`}
                                    type="number"
                                    inputMode="decimal"
                                    min="0"
                                    max={figure.max}
                                    step="0.1"
                                    required
                                    value={line[figure.name]}
                                    onChange={(event) =>
                                        change(
                                            index,
                                            figure.name,
                                            event.target.value,
                                        )
                                    }
                                />
                            </FormField>
                        ))}
                    </div>
                </fieldset>
            ))}
            <InputError message={errors.lines} role="alert" />
            <FormField id="draft-date" label="Date" error={errors.date}>
                <Input
                    id="draft-date"
                    type="date"
                    max={today}
                    required
                    value={form.data.date}
                    onChange={(event) =>
                        form.setData('date', event.target.value)
                    }
                />
            </FormField>
            <div className="grid grid-cols-2 gap-2">
                <Button disabled={form.processing || count === 0}>
                    {count === 1 ? 'Save 1 entry' : `Save ${count} entries`}
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    disabled={form.processing}
                    onClick={() => onDone(false)}
                >
                    Discard draft
                </Button>
            </div>
        </form>
    );
}

import { Minus, Plus } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

/** A number that can be typed, or changed with minus and plus. */
export function NumberStepper({
    id,
    name,
    what,
    defaultValue,
    min,
    max,
    step,
    lowestStep = min,
    decimals = false,
}: {
    id: string;
    name: string;
    /** What the buttons change, such as "reps". */
    what: string;
    defaultValue?: number;
    min: number;
    max: number;
    step: number;
    /** Where minus stops, if that is above the lowest value that can be typed. */
    lowestStep?: number;
    decimals?: boolean;
}) {
    const [value, setValue] = useState(String(defaultValue ?? ''));
    const [announced, setAnnounced] = useState('');

    /** The value one step away and within the limits, or null when that isn't a change in this direction. */
    const stepTo = (direction: 1 | -1): number | null => {
        const from = value === '' ? 0 : Number(value);
        const to = Math.min(
            max,
            Math.max(
                lowestStep,
                Math.round((from + direction * step) * 100) / 100,
            ),
        );

        return (to - from) * direction > 0 ? to : null;
    };

    const button = (direction: 1 | -1, label: string, icon: typeof Plus) => {
        const Icon = icon;
        const next = stepTo(direction);

        return (
            <Button
                type="button"
                variant="outline"
                size="icon"
                aria-label={label}
                // Not `disabled`, which would drop the focus of someone who just reached the limit.
                aria-disabled={next === null}
                className="shrink-0 aria-disabled:opacity-50"
                onClick={() => {
                    if (next !== null) {
                        setValue(String(next));
                        setAnnounced(String(next));
                    }
                }}
            >
                <Icon aria-hidden />
            </Button>
        );
    };

    return (
        <div className="flex items-center gap-2">
            {button(-1, `Less ${what}`, Minus)}
            <Input
                id={id}
                name={name}
                type="number"
                inputMode={decimals ? 'decimal' : 'numeric'}
                min={min}
                max={max}
                step={decimals ? 'any' : 1}
                value={value}
                onChange={(event) => setValue(event.target.value)}
                required
                className="no-spinner text-center text-lg font-semibold tabular-nums md:text-lg"
            />
            {button(1, `More ${what}`, Plus)}
            <span role="status" className="sr-only">
                {announced}
            </span>
        </div>
    );
}

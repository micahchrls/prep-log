import { Button } from '@/components/ui/button';

/** Buttons that switch between views in place, side by side in equal widths. */
export function ChoiceButtons<Value extends string>({
    label,
    choices,
    chosen,
    onChoose,
}: {
    /** What they choose, for screen readers. */
    label: string;
    choices: { value: Value; title: string }[];
    chosen: Value;
    onChoose: (value: Value) => void;
}) {
    return (
        <div
            role="group"
            aria-label={label}
            className="grid auto-cols-fr grid-flow-col gap-2"
        >
            {choices.map(({ value, title }) => (
                <Button
                    key={value}
                    variant={value === chosen ? 'secondary' : 'outline'}
                    aria-pressed={value === chosen}
                    className="px-2"
                    onClick={() => onChoose(value)}
                >
                    {title}
                </Button>
            ))}
        </div>
    );
}

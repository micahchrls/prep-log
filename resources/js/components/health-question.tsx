import InputError from '@/components/input-error';

/** The combined screening question. Only yes or no is sent and stored. */
export function HealthQuestion({
    answer,
    error,
}: {
    answer?: boolean;
    error?: string;
}) {
    return (
        <fieldset className="grid gap-3">
            <legend className="mb-3 text-sm font-medium">
                Does any of these apply to you?
            </legend>
            <ul className="list-disc space-y-1 pl-5 text-sm">
                <li>You are pregnant or breastfeeding</li>
                <li>You have ever had an eating disorder</li>
                <li>You have a condition that affects your diet</li>
            </ul>
            <div className="grid grid-cols-2 gap-3">
                {[
                    { value: '1', label: 'Yes', checked: answer === true },
                    { value: '0', label: 'No', checked: answer === false },
                ].map((option) => (
                    <label
                        key={option.value}
                        className="flex h-11 items-center gap-3 rounded-md border px-3 text-sm font-medium has-checked:border-foreground has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50"
                    >
                        <input
                            type="radio"
                            name="health_condition"
                            value={option.value}
                            defaultChecked={option.checked}
                            required
                            className="size-4 accent-foreground outline-none"
                        />
                        {option.label}
                    </label>
                ))}
            </div>
            <p className="text-sm text-muted-foreground">
                If yes, you can log everything, but Prep Log won&apos;t suggest
                calories, because its formulas aren&apos;t safe for you. We save
                only yes or no, never which one.
            </p>
            <InputError message={error} role="alert" />
        </fieldset>
    );
}

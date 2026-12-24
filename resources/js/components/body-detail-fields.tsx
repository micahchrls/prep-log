import { useState, useSyncExternalStore } from 'react';
import { FormField } from '@/components/form-field';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { Input } from '@/components/ui/input';

export type ActivityLevel = { value: string; text: string };

export type BodyDetails = {
    date_of_birth: string;
    height_cm: number;
    formula: string;
    activity_level: string;
    timezone: string;
};

/**
 * The browser's timezone. A server render can't know it, so it is null until the page has loaded.
 */
function useBrowserTimezone(): string | null {
    return useSyncExternalStore(
        () => () => {},
        () => Intl.DateTimeFormat().resolvedOptions().timeZone,
        () => null,
    );
}

/** The details targets are calculated from. The timezone starts as the browser's. */
export function BodyDetailFields({
    details,
    activityLevels,
    errors,
}: {
    details?: BodyDetails;
    activityLevels: ActivityLevel[];
    errors: Partial<Record<string, string>>;
}) {
    const browserTimezone = useBrowserTimezone();
    const [chosenTimezone, setChosenTimezone] = useState(details?.timezone);
    const timezone = chosenTimezone ?? browserTimezone ?? 'UTC';
    // The server's list can differ from the browser's, so only the browser fills it.
    const known = browserTimezone ? Intl.supportedValuesOf('timeZone') : [];
    const timezones = [...new Set([...known, 'UTC', timezone])].sort();

    return (
        <>
            <FormField
                id="date_of_birth"
                label="Date of birth"
                error={errors.date_of_birth}
            >
                <Input
                    id="date_of_birth"
                    name="date_of_birth"
                    type="date"
                    min="1900-01-01"
                    defaultValue={details?.date_of_birth}
                    autoComplete="bday"
                    required
                />
            </FormField>

            <FormField
                id="height_cm"
                label="Height (cm)"
                error={errors.height_cm}
            >
                <Input
                    id="height_cm"
                    name="height_cm"
                    type="number"
                    inputMode="decimal"
                    min="100"
                    max="250"
                    step="0.1"
                    defaultValue={details?.height_cm}
                    required
                />
            </FormField>

            <FormField
                id="formula"
                label="Calorie formula"
                help="The formula has a male and a female version. Choose the one that fits your body best."
                error={errors.formula}
            >
                <NativeSelect
                    id="formula"
                    name="formula"
                    defaultValue={details?.formula ?? ''}
                    required
                >
                    <option value="" disabled>
                        Choose one
                    </option>
                    <option value="female">Female version</option>
                    <option value="male">Male version</option>
                </NativeSelect>
            </FormField>

            <ActivityLevels
                levels={activityLevels}
                chosen={details?.activity_level}
                error={errors.activity_level}
            />

            <FormField
                id="timezone"
                label="Timezone"
                help="Decides which day an entry belongs to."
                error={errors.timezone}
            >
                <NativeSelect
                    id="timezone"
                    name="timezone"
                    value={timezone}
                    onChange={(event) => setChosenTimezone(event.target.value)}
                    required
                >
                    {timezones.map((name) => (
                        <option key={name} value={name}>
                            {name.replaceAll('_', ' ')}
                        </option>
                    ))}
                </NativeSelect>
            </FormField>
        </>
    );
}

/** Radio buttons, because a closed list cuts these texts off on a phone. */
function ActivityLevels({
    levels,
    chosen,
    error,
}: {
    levels: ActivityLevel[];
    chosen?: string;
    error?: string;
}) {
    return (
        <fieldset aria-describedby="activity-level-help" className="grid gap-2">
            <legend className="mb-2 text-sm leading-none font-medium">
                Activity level
            </legend>
            {levels.map((level) => (
                <label
                    key={level.value}
                    className="flex min-h-11 items-center gap-3 rounded-md border bg-card px-3 py-2 text-sm has-checked:border-primary has-focus-visible:ring-[3px] has-focus-visible:ring-ring"
                >
                    <input
                        type="radio"
                        name="activity_level"
                        value={level.value}
                        defaultChecked={level.value === chosen}
                        required
                        className="size-5 shrink-0 accent-primary outline-none"
                    />
                    {level.text}
                </label>
            ))}
            <p
                id="activity-level-help"
                className="text-sm text-muted-foreground"
            >
                A workout means about an hour. If you choose the wrong level,
                your check-ins correct it.
            </p>
            <InputError message={error} role="alert" />
        </fieldset>
    );
}

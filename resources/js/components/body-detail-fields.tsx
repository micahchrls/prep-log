import { useState, useSyncExternalStore } from 'react';
import { FormField } from '@/components/form-field';
import { NativeSelect } from '@/components/native-select';
import { Input } from '@/components/ui/input';

const activityLevels = [
    { value: 'sitting', label: 'Mostly sitting' },
    { value: 'light', label: 'Light: on your feet some of the day' },
    { value: 'active', label: 'Active: on your feet most of the day' },
    { value: 'very_active', label: 'Very active: hard physical work' },
];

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
    errors,
}: {
    details?: BodyDetails;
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

            <FormField
                id="activity_level"
                label="Activity level"
                help="A usual day, including training."
                error={errors.activity_level}
            >
                <NativeSelect
                    id="activity_level"
                    name="activity_level"
                    defaultValue={details?.activity_level ?? ''}
                    required
                >
                    <option value="" disabled>
                        Choose one
                    </option>
                    {activityLevels.map((level) => (
                        <option key={level.value} value={level.value}>
                            {level.label}
                        </option>
                    ))}
                </NativeSelect>
            </FormField>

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

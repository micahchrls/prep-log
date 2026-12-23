import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ChoiceButtons } from '@/components/choice-buttons';
import { FormField } from '@/components/form-field';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import type { Photo, Pose } from '@/components/progress-photos';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { formatDate } from '@/lib/dates';
import { store } from '@/routes/photo-reviews';

const maxPhotos = 6;

/** Chooses photos of one date, or of two dates in the same poses, and names them before they are sent. */
export function PhotoReviewForm({
    photos,
    poses,
}: {
    /** Newest date first. */
    photos: Photo[];
    poses: Pose[];
}) {
    const dates = [...new Set(photos.map(({ date }) => date))];
    const posesOn = (date: string) =>
        photos.filter((photo) => photo.date === date).map(({ pose }) => pose);
    const sharedPoses = (one: string, other: string) =>
        posesOn(one).filter((pose) => posesOn(other).includes(pose));
    /** Dates that have a pose in common with this one. */
    const partnersOf = (date: string) =>
        dates.filter(
            (other) => other !== date && sharedPoses(date, other).length > 0,
        );
    const comparable = dates.filter((date) => partnersOf(date).length > 0);

    const [chosenKind, setChosenKind] = useState<'one' | 'two'>('one');
    const [chosenDate, setChosenDate] = useState('');
    const [chosenOther, setChosenOther] = useState('');
    const [leftOut, setLeftOut] = useState<string[]>([]);
    const [sending, setSending] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    // A choice may be gone after a photo is deleted, so each falls back to one that is still there.
    const kind = comparable.length > 0 ? chosenKind : 'one';
    const options = kind === 'two' ? comparable : dates;
    const date = options.includes(chosenDate) ? chosenDate : options[0];
    const partners = kind === 'two' ? partnersOf(date) : [];
    const other = partners.includes(chosenOther) ? chosenOther : partners[0];
    const chosenDates = kind === 'two' ? [date, other].sort() : [date];

    const available = kind === 'two' ? sharedPoses(date, other) : posesOn(date);
    const maxPoses = maxPhotos / chosenDates.length;
    const wanted = available.filter((pose) => !leftOut.includes(pose));
    const chosenPoses = wanted.slice(0, maxPoses);
    const nameOf = (pose: string) =>
        poses.find(({ value }) => value === pose)?.label ?? pose;
    const chosen = photos.filter(
        (photo) =>
            chosenDates.includes(photo.date) &&
            chosenPoses.includes(photo.pose),
    );
    const named = `${chosen.length} ${chosen.length === 1 ? 'photo' : 'photos'}`;

    const choose = (pose: string, isChosen: boolean) =>
        setLeftOut(
            available.filter((each) =>
                each === pose ? !isChosen : !chosenPoses.includes(each),
            ),
        );

    const send = () =>
        router.post(
            store.url(),
            { photo_ids: chosen.map(({ id }) => id) },
            {
                preserveScroll: true,
                onStart: () => {
                    setSending(true);
                    setErrors({});
                },
                onError: setErrors,
                onFinish: () => setSending(false),
            },
        );

    const problem = errors.review ?? errors.photo_ids;

    return (
        <div className="grid gap-4">
            {comparable.length > 0 && (
                <ChoiceButtons
                    label="What to review"
                    choices={[
                        { value: 'one', title: 'One date' },
                        { value: 'two', title: 'Two dates' },
                    ]}
                    chosen={kind}
                    onChoose={setChosenKind}
                />
            )}
            <div className="grid gap-3 sm:grid-cols-2">
                <FormField id="review-date" label="Date">
                    <DateOptions
                        id="review-date"
                        dates={options}
                        chosen={date}
                        onChoose={setChosenDate}
                    />
                </FormField>
                {kind === 'two' && (
                    <FormField id="review-other" label="Compared with">
                        <DateOptions
                            id="review-other"
                            dates={partners}
                            chosen={other}
                            onChoose={setChosenOther}
                        />
                    </FormField>
                )}
            </div>
            <fieldset className="grid gap-1">
                <legend className="mb-1 text-sm font-medium">
                    Poses, at most {maxPoses}
                </legend>
                {available.map((pose) => (
                    <Label
                        key={pose}
                        className="flex min-h-11 items-center gap-3 font-normal"
                    >
                        <Checkbox
                            checked={chosenPoses.includes(pose)}
                            disabled={
                                chosenPoses.length >= maxPoses &&
                                !chosenPoses.includes(pose)
                            }
                            onCheckedChange={(isChosen) =>
                                choose(pose, isChosen === true)
                            }
                        />
                        {nameOf(pose)}
                    </Label>
                ))}
            </fieldset>
            {chosen.length > 0 && (
                <p className="text-sm text-muted-foreground">
                    Sent to Anthropic: {chosenPoses.map(nameOf).join(', ')},
                    from {chosenDates.map(formatDate).join(' and ')}.
                </p>
            )}
            <InputError message={problem} role="alert" />
            {errors.note && (
                <Alert>
                    <AlertDescription>{errors.note}</AlertDescription>
                </Alert>
            )}
            <Button
                disabled={sending || chosen.length === 0}
                onClick={send}
                className="h-auto min-h-11 whitespace-normal"
            >
                {sending
                    ? 'Reviewing, this can take 2 minutes'
                    : `Send ${named} for review`}
            </Button>
        </div>
    );
}

function DateOptions({
    id,
    dates,
    chosen,
    onChoose,
}: {
    id: string;
    dates: string[];
    chosen: string;
    onChoose: (date: string) => void;
}) {
    return (
        <NativeSelect
            id={id}
            value={chosen}
            onChange={(event) => onChoose(event.target.value)}
        >
            {dates.map((date) => (
                <option key={date} value={date}>
                    {formatDate(date)}
                </option>
            ))}
        </NativeSelect>
    );
}

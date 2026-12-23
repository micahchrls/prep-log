import { useState } from 'react';
import type { CSSProperties } from 'react';
import { ChoiceButtons } from '@/components/choice-buttons';
import { FormField } from '@/components/form-field';
import { NativeSelect } from '@/components/native-select';
import { Panel } from '@/components/panel';
import type { Photo, Pose } from '@/components/progress-photos';
import { formatDate } from '@/lib/dates';
import { show } from '@/routes/photos';

/** Two dates in the same pose, one over the other with a slider, or side by side. */
export function PhotoComparison({
    photos,
    poses,
}: {
    /** Newest date first. */
    photos: Photo[];
    poses: Pose[];
}) {
    const comparable = poses.filter(
        ({ value }) => photos.filter(({ pose }) => pose === value).length > 1,
    );
    const [chosenPose, setChosenPose] = useState('');
    const [chosenFirst, setChosenFirst] = useState('');
    const [chosenSecond, setChosenSecond] = useState('');
    const [view, setView] = useState<'slider' | 'side'>('slider');

    if (comparable.length === 0) {
        return (
            <Panel>
                <h3 className="font-semibold">Compare two dates</h3>
                <p className="text-sm text-muted-foreground">
                    Add a second photo in the same pose, from another date, to
                    compare them here.
                </p>
            </Panel>
        );
    }

    // A choice may be gone after a photo is deleted or another pose is chosen. Then the longest time apart shows.
    const pose =
        comparable.find(({ value }) => value === chosenPose) ?? comparable[0];
    const dated = photos.filter((photo) => photo.pose === pose.value);
    const second =
        dated.find(({ id }) => id === chosenSecond && id !== chosenFirst) ??
        dated.find(({ id }) => id !== chosenFirst) ??
        dated[0];
    const first =
        dated.find(({ id }) => id === chosenFirst) ??
        dated.findLast(({ id }) => id !== second.id) ??
        dated[0];

    return (
        <Panel>
            <h3 className="font-semibold">Compare two dates</h3>
            <div className="grid gap-3 sm:grid-cols-3">
                <FormField id="compare-pose" label="Pose">
                    <NativeSelect
                        id="compare-pose"
                        value={pose.value}
                        onChange={(event) => setChosenPose(event.target.value)}
                    >
                        {comparable.map(({ value, label }) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </NativeSelect>
                </FormField>
                <DateSelect
                    id="compare-first"
                    label="First date"
                    photos={dated}
                    chosen={first}
                    other={second}
                    onChoose={setChosenFirst}
                />
                <DateSelect
                    id="compare-second"
                    label="Second date"
                    photos={dated}
                    chosen={second}
                    other={first}
                    onChoose={setChosenSecond}
                />
            </div>
            <ChoiceButtons
                label="How to compare"
                choices={[
                    { value: 'slider', title: 'Slider' },
                    { value: 'side', title: 'Side by side' },
                ]}
                chosen={view}
                onChoose={setView}
            />
            {view === 'slider' ? (
                <Slider first={first} second={second} poseName={pose.label} />
            ) : (
                <div className="grid grid-cols-2 gap-2">
                    {[first, second].map((photo) => (
                        <figure key={photo.id} className="grid gap-1">
                            <Picture
                                photo={photo}
                                poseName={pose.label}
                                className="aspect-3/4 w-full rounded-md bg-muted"
                            />
                            <figcaption className="text-center text-sm">
                                {formatDate(photo.date)}
                            </figcaption>
                        </figure>
                    ))}
                </div>
            )}
        </Panel>
    );
}

function DateSelect({
    id,
    label,
    photos,
    chosen,
    other,
    onChoose,
}: {
    id: string;
    label: string;
    photos: Photo[];
    chosen: Photo;
    /** The photo it is compared with, which can't be chosen twice. */
    other: Photo;
    onChoose: (id: string) => void;
}) {
    return (
        <FormField id={id} label={label}>
            <NativeSelect
                id={id}
                value={chosen.id}
                onChange={(event) => onChoose(event.target.value)}
            >
                {photos.map((photo) => (
                    <option
                        key={photo.id}
                        value={photo.id}
                        disabled={photo.id === other.id}
                    >
                        {formatDate(photo.date)}
                    </option>
                ))}
            </NativeSelect>
        </FormField>
    );
}

function Slider({
    first,
    second,
    poseName,
}: {
    first: Photo;
    second: Photo;
    poseName: string;
}) {
    /** How much of the first photo shows, in percent from the left. */
    const [share, setShare] = useState(50);

    return (
        <div className="grid gap-2">
            <div className="relative mx-auto aspect-3/4 w-full max-w-md overflow-hidden rounded-md bg-muted">
                <Picture
                    photo={second}
                    poseName={poseName}
                    className="absolute inset-0 size-full"
                />
                <Picture
                    photo={first}
                    poseName={poseName}
                    className="absolute inset-0 size-full bg-muted"
                    style={{ clipPath: `inset(0 ${100 - share}% 0 0)` }}
                />
                <div
                    aria-hidden
                    className="absolute inset-y-0 w-0.5 -translate-x-1/2 bg-white shadow-[0_0_0_1px_rgb(0_0_0/0.4)]"
                    style={{ left: `${share}%` }}
                />
            </div>
            <div className="mx-auto grid w-full max-w-md gap-1">
                <input
                    type="range"
                    min="0"
                    max="100"
                    value={share}
                    onChange={(event) => setShare(Number(event.target.value))}
                    aria-label="How much of the first date shows"
                    aria-valuetext={`${share}% of ${formatDate(first.date)}`}
                    className="h-11 w-full cursor-pointer accent-primary outline-none focus-visible:ring-[3px] focus-visible:ring-ring"
                />
                <p className="flex justify-between text-sm">
                    <span>{formatDate(first.date)}</span>
                    <span>{formatDate(second.date)}</span>
                </p>
            </div>
        </div>
    );
}

function Picture({
    photo,
    poseName,
    className,
    style,
}: {
    photo: Photo;
    poseName: string;
    className: string;
    style?: CSSProperties;
}) {
    return (
        <img
            src={show.url(photo.id)}
            alt={`${poseName}, ${formatDate(photo.date)}`}
            className={`object-contain ${className}`}
            style={style}
        />
    );
}

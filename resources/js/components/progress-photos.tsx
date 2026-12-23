import { Folded } from '@/components/folded';
import { Panel } from '@/components/panel';
import { PhotoComparison } from '@/components/photo-comparison';
import { PhotoForm } from '@/components/photo-form';
import { PhotoReviews } from '@/components/photo-reviews';
import type { ReviewState } from '@/components/photo-reviews';
import { RowActions } from '@/components/row-actions';
import { formatDate } from '@/lib/dates';
import { destroy, show } from '@/routes/photos';

export type Photo = {
    id: string;
    date: string;
    pose: string;
    width: number;
    height: number;
};

export type Pose = { value: string; label: string };

/** Adds, compares and lists progress photos. */
export function ProgressPhotos({
    today,
    photos,
    poses,
    review,
}: {
    today: string;
    /** Newest date first. */
    photos: Photo[];
    poses: Pose[];
    /** Missing for someone tracking only, who gets no reviews. */
    review?: ReviewState;
}) {
    const nameOf = (pose: string) =>
        poses.find(({ value }) => value === pose)?.label ?? pose;
    const dates = [...new Set(photos.map(({ date }) => date))];

    const reviews = review && (
        <PhotoReviews state={review} photos={photos} poses={poses} />
    );

    return (
        <>
            <Panel>
                <h3 className="font-semibold">Add a photo</h3>
                <PhotoForm today={today} poses={poses} />
                <Folded label="Tips for photos that compare well">
                    <ul className="grid list-disc gap-1 pl-5 text-muted-foreground">
                        <li>
                            Leave your face out. Turn away or crop the photo.
                        </li>
                        <li>
                            Use the same spot, light and time of day, such as in
                            the morning before you eat.
                        </li>
                        <li>
                            Put the camera at the same height and distance, on
                            something steady, with your whole body in view.
                        </li>
                        <li>Wear similar clothes, and hold the same pose.</li>
                        <li>
                            Leave a few weeks between photos. From day to day,
                            light and water change more than your body does.
                        </li>
                    </ul>
                </Folded>
            </Panel>

            {photos.length === 0 ? (
                <>
                    <p className="text-sm text-muted-foreground">
                        No photos yet. Only you can open the ones you add.
                    </p>
                    {/* Without photos, it can still be turned off. */}
                    {review?.hasConsented && reviews}
                </>
            ) : (
                <>
                    <PhotoComparison photos={photos} poses={poses} />
                    {reviews}
                    <section className="grid gap-4">
                        <h3 className="font-medium">All photos</h3>
                        {dates.map((date) => (
                            <section key={date} className="grid gap-2">
                                <h4 className="text-sm font-medium">
                                    {formatDate(date)}
                                </h4>
                                <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                    {photos
                                        .filter((photo) => photo.date === date)
                                        .map((photo) => (
                                            <GalleryPhoto
                                                key={photo.id}
                                                photo={photo}
                                                poseName={nameOf(photo.pose)}
                                            />
                                        ))}
                                </ul>
                            </section>
                        ))}
                    </section>
                </>
            )}
        </>
    );
}

function GalleryPhoto({ photo, poseName }: { photo: Photo; poseName: string }) {
    const name = `${poseName}, ${formatDate(photo.date)}`;

    return (
        <li className="min-w-0 overflow-hidden rounded-md border bg-card">
            <a
                href={show.url(photo.id)}
                target="_blank"
                rel="noreferrer"
                aria-label={`Open ${name} in a new tab`}
                className="block outline-none focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:ring-inset"
            >
                <img
                    src={show.url(photo.id)}
                    alt=""
                    width={photo.width}
                    height={photo.height}
                    loading="lazy"
                    className="aspect-3/4 w-full bg-muted object-cover"
                />
            </a>
            <div className="flex items-center gap-1 pl-3">
                <p className="min-w-0 flex-1 text-sm">{poseName}</p>
                <RowActions
                    name={`photo: ${name}`}
                    deleteUrl={destroy.url(photo.id)}
                />
            </div>
        </li>
    );
}

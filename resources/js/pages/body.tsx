import { Head } from '@inertiajs/react';
import { BodyOverview } from '@/components/body-overview';
import type { Overview } from '@/components/body-overview';
import Heading from '@/components/heading';
import { LinkTabs } from '@/components/link-tabs';
import type { MeasurementRecord } from '@/components/measurement-form';
import type { Trend } from '@/components/measurement-trend';
import { Measurements } from '@/components/measurements';
import type { ReviewState } from '@/components/photo-reviews';
import { ProgressPhotos } from '@/components/progress-photos';
import type { Photo, Pose } from '@/components/progress-photos';
import { body } from '@/routes';

type Part = 'overview' | 'photos' | 'measurements';

type Props = {
    part: Part;
    /** Someone tracking only has no Overview. */
    parts: Part[];
    /** Overview, photos and poses are only sent while they show. */
    overview?: Overview;
    photos?: Photo[];
    poses?: Pose[];
    review?: ReviewState;
    today: string;
    trends: Trend[];
    measurements: MeasurementRecord[];
};

const partNames: Record<Part, string> = {
    overview: 'Overview',
    photos: 'Photos',
    measurements: 'Measurements',
};

export default function Body({
    part,
    parts,
    overview,
    photos,
    poses,
    review,
    today,
    trends,
    measurements,
}: Props) {
    return (
        <>
            <Head title="Body" />
            <div className="grid max-w-2xl gap-6 p-4 md:p-6">
                <Heading title="Body" variant="small" />
                {parts.length > 1 && (
                    <LinkTabs
                        label="Parts of Body"
                        tabs={parts.map((name) => ({
                            title: partNames[name],
                            href: body({ query: { part: name } }),
                            isCurrent: name === part,
                        }))}
                    />
                )}
                {overview && <BodyOverview overview={overview} />}
                {photos && poses && (
                    <ProgressPhotos
                        today={today}
                        photos={photos}
                        poses={poses}
                        review={review}
                    />
                )}
                {part === 'measurements' && (
                    <Measurements
                        today={today}
                        trends={trends}
                        measurements={measurements}
                    />
                )}
            </div>
        </>
    );
}

Body.layout = {
    breadcrumbs: [{ title: 'Body', href: body() }],
};

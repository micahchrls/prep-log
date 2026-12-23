import { Head } from '@inertiajs/react';
import { BodyOverview } from '@/components/body-overview';
import type { Overview } from '@/components/body-overview';
import Heading from '@/components/heading';
import { LinkTabs } from '@/components/link-tabs';
import type { MeasurementRecord } from '@/components/measurement-form';
import type { Trend } from '@/components/measurement-trend';
import { Measurements } from '@/components/measurements';
import { body } from '@/routes';

type Part = 'overview' | 'measurements';

type Props = {
    part: Part;
    /** Someone tracking only has no Overview. */
    parts: Part[];
    /** Only sent while it shows. */
    overview?: Overview;
    today: string;
    trends: Trend[];
    measurements: MeasurementRecord[];
};

const partNames: Record<Part, string> = {
    overview: 'Overview',
    measurements: 'Measurements',
};

export default function Body({
    part,
    parts,
    overview,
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

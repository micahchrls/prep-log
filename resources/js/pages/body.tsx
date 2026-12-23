import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { MeasurementForm, siteNames } from '@/components/measurement-form';
import type { MeasurementRecord, Site } from '@/components/measurement-form';
import { MeasurementTrend } from '@/components/measurement-trend';
import type { Trend } from '@/components/measurement-trend';
import { RowActions } from '@/components/row-actions';
import { formatDate } from '@/lib/dates';
import { body } from '@/routes';
import { destroy } from '@/routes/measurements';

type Props = {
    today: string;
    trends: Trend[];
    measurements: MeasurementRecord[];
};

export default function Body({ today, trends, measurements }: Props) {
    return (
        <>
            <Head title="Body" />
            <div className="grid max-w-2xl gap-8 p-4 md:p-6">
                <Heading title="Body" variant="small" />
                <section className="grid gap-3">
                    <h3 className="font-medium">Add measurements</h3>
                    <MeasurementForm today={today} />
                </section>

                {measurements.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No measurements yet. Save one to see how it changes over
                        time.
                    </p>
                ) : (
                    <>
                        {trends.map((trend) => (
                            <MeasurementTrend key={trend.site} trend={trend} />
                        ))}
                        <section className="grid gap-3">
                            <h3 className="font-medium">All records</h3>
                            <ul className="divide-y rounded-md border bg-card">
                                {measurements.map((record) => (
                                    <li
                                        key={record.id}
                                        className="flex items-center gap-2 py-1.5 pr-1 pl-3"
                                    >
                                        <div className="min-w-0 flex-1 text-sm">
                                            <p>{formatDate(record.date)}</p>
                                            <p className="text-muted-foreground tabular-nums">
                                                {describe(record)}
                                            </p>
                                        </div>
                                        <RowActions
                                            name={`measurements on ${formatDate(record.date)}`}
                                            deleteUrl={destroy.url(record.id)}
                                            editForm={(close) => (
                                                <MeasurementForm
                                                    today={today}
                                                    record={record}
                                                    onSaved={close}
                                                />
                                            )}
                                        />
                                    </li>
                                ))}
                            </ul>
                        </section>
                    </>
                )}
            </div>
        </>
    );
}

/** Waist 84.5 cm, arm 36 cm */
function describe(record: MeasurementRecord): string {
    const text = (Object.keys(siteNames) as Site[])
        .filter((site) => record[site] !== null)
        .map((site) => `${site} ${record[site]} cm`)
        .join(', ');

    return text.charAt(0).toUpperCase() + text.slice(1);
}

Body.layout = {
    breadcrumbs: [{ title: 'Body', href: body() }],
};

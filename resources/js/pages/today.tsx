import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { dashboard } from '@/routes';

export default function Today() {
    return (
        <>
            <Head title="Today" />
            <div className="p-4 md:p-6">
                <Heading
                    title="Today"
                    description="Your weight, food and targets for the day will be here."
                />
            </div>
        </>
    );
}

Today.layout = {
    breadcrumbs: [{ title: 'Today', href: dashboard() }],
};

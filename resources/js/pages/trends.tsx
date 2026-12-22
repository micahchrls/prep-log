import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { trends } from '@/routes';

export default function Trends() {
    return (
        <>
            <Head title="Trends" />
            <div className="p-4 md:p-6">
                <Heading
                    title="Trends"
                    description="Your weight, calories and protein over time will be here."
                />
            </div>
        </>
    );
}

Trends.layout = {
    breadcrumbs: [{ title: 'Trends', href: trends() }],
};

import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { lifts } from '@/routes';

export default function Lifts() {
    return (
        <>
            <Head title="Lifts" />
            <div className="p-4 md:p-6">
                <Heading
                    title="Lifts"
                    description="Your sets, key lifts and strength trends will be here."
                />
            </div>
        </>
    );
}

Lifts.layout = {
    breadcrumbs: [{ title: 'Lifts', href: lifts() }],
};

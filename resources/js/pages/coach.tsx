import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { coach } from '@/routes';

export default function Coach() {
    return (
        <>
            <Head title="Coach" />
            <div className="p-4 md:p-6">
                <Heading
                    title="Coach"
                    description="Answers about your own logs will be here."
                />
            </div>
        </>
    );
}

Coach.layout = {
    breadcrumbs: [{ title: 'Coach', href: coach() }],
};

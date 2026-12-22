import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { body } from '@/routes';

export default function Body() {
    return (
        <>
            <Head title="Body" />
            <div className="p-4 md:p-6">
                <Heading
                    title="Body"
                    description="Your waist, chest, arm and thigh measurements will be here."
                />
            </div>
        </>
    );
}

Body.layout = {
    breadcrumbs: [{ title: 'Body', href: body() }],
};

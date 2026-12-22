import { Head } from '@inertiajs/react';
import { CoachConsent, WithdrawConsent } from '@/components/coach-consent';
import Heading from '@/components/heading';
import { coach } from '@/routes';

export type CoachAccess = 'not_set_up' | 'needs_consent' | 'ready';

type Props = {
    access: CoachAccess;
    hasConsented: boolean;
};

export default function Coach({ access, hasConsented }: Props) {
    return (
        <>
            <Head title="Coach" />
            <div className="grid max-w-xl gap-6 p-4 md:p-6">
                <Heading
                    title="Coach"
                    description="Answers about your own logs."
                    variant="small"
                />
                {access === 'not_set_up' && (
                    <p className="text-sm">
                        The coach isn&apos;t set up here. Everything else in
                        Prep Log works without it.
                    </p>
                )}
                {access === 'needs_consent' && <CoachConsent />}
                {access === 'ready' && (
                    <p className="text-sm">
                        The coach is on. Asking questions comes next.
                    </p>
                )}
                {hasConsented && <WithdrawConsent />}
            </div>
        </>
    );
}

Coach.layout = {
    breadcrumbs: [{ title: 'Coach', href: coach() }],
};

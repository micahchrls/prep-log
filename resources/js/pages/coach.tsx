import { Head } from '@inertiajs/react';
import { CoachChat } from '@/components/coach-chat';
import type { CoachMessage } from '@/components/coach-chat';
import { CoachConsent, WithdrawConsent } from '@/components/coach-consent';
import Heading from '@/components/heading';
import { coach } from '@/routes';

export type CoachAccess = 'not_set_up' | 'needs_consent' | 'ready';

type Props = {
    access: CoachAccess;
    hasConsented: boolean;
    /** Missing for someone tracking only, who can't ask questions. */
    messages?: CoachMessage[];
};

export default function Coach({ access, hasConsented, messages }: Props) {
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
                {messages && (
                    <CoachChat
                        messages={messages}
                        canAsk={access === 'ready'}
                    />
                )}
                {!messages && access === 'ready' && (
                    <p className="text-sm">
                        The coach is on. While you only track, it doesn&apos;t
                        answer questions. It can still turn typed food and
                        workouts into log entries on Today and Lifts.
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

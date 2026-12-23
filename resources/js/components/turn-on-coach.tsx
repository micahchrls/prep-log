import { Link } from '@inertiajs/react';
import { coach } from '@/routes';

/** Says what the coach could do here, for someone who hasn't agreed to it. */
export function TurnOnCoach({ offer }: { offer: string }) {
    return (
        <p className="text-sm text-muted-foreground">
            {offer}{' '}
            <Link
                href={coach()}
                className="text-primary underline underline-offset-4"
            >
                Turn on the coach
            </Link>
        </p>
    );
}

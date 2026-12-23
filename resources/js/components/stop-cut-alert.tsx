import { Link } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { goal } from '@/routes';

/** Shown on any day while someone on a cut is underweight. */
export function StopCutAlert() {
    return (
        <Alert variant="warning">
            <TriangleAlert aria-hidden />
            <AlertTitle role="heading" aria-level={3}>
                Time to stop your cut
            </AlertTitle>
            <AlertDescription>
                <p>
                    Your weight gives a BMI below 18.5, so losing more
                    isn&apos;t safe.{' '}
                    <Link
                        href={goal()}
                        className="font-medium text-current underline underline-offset-4"
                    >
                        Switch to maintenance on the Goal screen
                    </Link>
                    . Nothing changes until you do.
                </p>
            </AlertDescription>
        </Alert>
    );
}

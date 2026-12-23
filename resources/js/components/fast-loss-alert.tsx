import { Link } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { goal } from '@/routes';

export type FastLoss = {
    weeklyRate: number;
    isBelowTarget: boolean;
    /** After two weeks in a row, unless they ate below their target. */
    suggestsRaise: boolean;
};

/** Shown on any day while someone loses over 1% a week. */
export function FastLossAlert({ fastLoss }: { fastLoss: FastLoss }) {
    return (
        <Alert variant="warning">
            <TriangleAlert aria-hidden />
            <AlertTitle role="heading" aria-level={3}>
                You&apos;re losing weight fast
            </AlertTitle>
            <AlertDescription>
                <p>
                    Your average fell by {Math.abs(fastLoss.weeklyRate)}% last
                    week. Losing over 1% a week can cost you muscle and energy.
                </p>
                {fastLoss.isBelowTarget && (
                    <p>You ate less than your target. Eat up to it.</p>
                )}
                {fastLoss.suggestsRaise && (
                    <p>
                        You also lost over 1% the week before. Consider setting
                        a higher target by hand on the{' '}
                        <Link
                            href={goal()}
                            className="font-medium text-current underline underline-offset-4"
                        >
                            Goal screen
                        </Link>
                        .
                    </p>
                )}
            </AlertDescription>
        </Alert>
    );
}

import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { create } from '@/routes/setup';

/** Shown in place of a main screen until the person finishes set-up. */
export function SetupPrompt() {
    return (
        <div className="grid justify-items-start gap-4 p-4 md:p-6">
            <h1 className="text-xl font-semibold tracking-tight">
                Finish setting up
            </h1>
            <p className="max-w-prose text-muted-foreground">
                Prep Log needs a few details, such as your height and weight,
                before you can start logging. It takes about a minute.
            </p>
            <Button asChild size="lg">
                <Link href={create()}>Finish set-up</Link>
            </Button>
        </div>
    );
}

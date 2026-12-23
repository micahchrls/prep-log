import { Form } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { destroy, store } from '@/routes/coach-consent';

/** What is shared, with whom and for how long, before a person agrees. */
export function CoachConsent() {
    return (
        <section className="grid gap-5 text-sm">
            <p>
                The coach is off. It uses Claude, an AI model made by Anthropic,
                a company in the United States. If you agree, Prep Log sends
                Anthropic the data below, only when you use the coach.
            </p>
            <SharedData
                title="When you ask a question"
                items={[
                    'Your question, today’s date and the last 20 messages of the conversation',
                    'Your age, height, goal and targets',
                    'Your latest check-in, with its result and reasons',
                    'Your last 28 days of weigh-ins, food, lifts and measurements',
                ]}
            />
            <SharedData
                title="When you turn typed text into log entries"
                items={[
                    'The text you typed and today’s date',
                    'The names of the exercises in your list',
                ]}
            />
            <SharedData
                title="Never sent"
                items={[
                    'Your name, email or date of birth',
                    'Your answer to the health question',
                    'Whether your calories use the male or female formula',
                ]}
            />
            <p>
                Anything you type is sent as you wrote it, so leave out what you
                don&apos;t want to share.
            </p>
            <div className="grid gap-1">
                <h3 className="font-medium">How long it is kept</h3>
                <p>
                    Anthropic keeps requests for 30 days, and can keep flagged
                    content longer. Prep Log keeps your conversation until you
                    clear it or delete your account.
                </p>
            </div>
            <p>
                You can turn the coach off again at any time. That stops new
                requests, but doesn&apos;t recall what was already sent.
            </p>
            <Form {...store.form()}>
                {({ processing }) => (
                    <Button disabled={processing} className="w-full">
                        Agree and turn on the coach
                    </Button>
                )}
            </Form>
        </section>
    );
}

/** Turns the coach off again. */
export function WithdrawConsent() {
    return (
        <Form {...destroy.form()}>
            {({ processing }) => (
                <div className="grid gap-2 border-t pt-4 text-sm">
                    <p className="text-muted-foreground">
                        You agreed to share data with Anthropic when you use the
                        coach.
                    </p>
                    <Button
                        variant="outline"
                        size="sm"
                        disabled={processing}
                        className="w-fit"
                    >
                        Turn the coach off
                    </Button>
                </div>
            )}
        </Form>
    );
}

/** One list of what is or isn't sent. */
export function SharedData({
    title,
    items,
}: {
    title: string;
    items: string[];
}) {
    return (
        <div className="grid gap-1">
            <h3 className="font-medium">{title}</h3>
            <ul className="list-disc space-y-1 pl-5">
                {items.map((item) => (
                    <li key={item}>{item}</li>
                ))}
            </ul>
        </div>
    );
}

import { Form, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { FormField } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { askCoach } from '@/lib/ask-coach';
import { destroy } from '@/routes/coach-messages';

export type CoachMessage = {
    id: number;
    role: 'user' | 'assistant';
    text: string;
};

/** The saved conversation and, while the coach can be used, a box for the next question. */
export function CoachChat({
    messages,
    canAsk,
}: {
    messages: CoachMessage[];
    canAsk: boolean;
}) {
    const [question, setQuestion] = useState('');
    const [error, setError] = useState<string>();
    /** The answer so far, or null while none is being written. */
    const [answer, setAnswer] = useState<string | null>(null);
    const request = useRef<AbortController>(null);
    const isAsking = answer !== null;

    useEffect(() => () => request.current?.abort(), []);

    const ask = async () => {
        const controller = new AbortController();
        request.current = controller;
        setError(undefined);
        setAnswer('');

        const problem = await askCoach(
            question,
            (text) => setAnswer((soFar) => (soFar ?? '') + text),
            controller.signal,
        );

        if (controller.signal.aborted) {
            return;
        }

        if (problem !== null) {
            setAnswer(null);
            setError(problem);

            return;
        }

        setQuestion('');
        // The written answer stays until the saved one replaces it.
        router.reload({ only: ['messages'], onFinish: () => setAnswer(null) });
    };

    return (
        <section className="grid gap-4">
            {(messages.length > 0 || isAsking) && (
                <div
                    role="log"
                    aria-label="Conversation"
                    aria-busy={isAsking}
                    className="grid gap-4 text-sm"
                >
                    {messages.map((message) => (
                        <Message key={message.id} role={message.role}>
                            {message.text}
                        </Message>
                    ))}
                    {isAsking && (
                        <>
                            {question !== '' && (
                                <Message role="user">{question}</Message>
                            )}
                            {answer === '' ? (
                                <p className="flex items-center gap-2 text-muted-foreground">
                                    <Spinner /> Reading your logs…
                                </p>
                            ) : (
                                <Message role="assistant">{answer}</Message>
                            )}
                        </>
                    )}
                </div>
            )}

            {canAsk && (
                <form
                    className="grid gap-3"
                    onSubmit={(event) => {
                        event.preventDefault();
                        void ask();
                    }}
                >
                    <FormField
                        id="coach-question"
                        label="Your question"
                        help="The coach can make mistakes. It isn’t a doctor."
                        error={error}
                    >
                        <textarea
                            id="coach-question"
                            rows={3}
                            maxLength={2000}
                            required
                            readOnly={isAsking}
                            placeholder="Am I losing weight at a good rate?"
                            value={question}
                            onChange={(event) =>
                                setQuestion(event.target.value)
                            }
                            className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
                        />
                    </FormField>
                    <Button disabled={isAsking}>
                        {isAsking ? 'Answering…' : 'Ask the coach'}
                    </Button>
                </form>
            )}

            {messages.length > 0 && !isAsking && <ClearConversation />}
        </section>
    );
}

/** The text is shown as it is, so HTML in it stays visible instead of being used. */
function Message({
    role,
    children,
}: {
    role: CoachMessage['role'];
    children: string;
}) {
    return (
        <div
            className={
                role === 'user' ? 'ml-8 rounded-md bg-muted px-3 py-2' : ''
            }
        >
            <span className="sr-only">
                {role === 'user' ? 'You: ' : 'Coach: '}
            </span>
            <p className="break-words whitespace-pre-wrap">{children}</p>
        </div>
    );
}

function ClearConversation() {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button variant="outline" size="sm" className="w-fit">
                    Clear conversation
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>Clear the conversation?</DialogTitle>
                <DialogDescription>
                    This deletes every question and answer. You can&apos;t undo
                    it.
                </DialogDescription>
                <Form {...destroy.form()}>
                    {({ processing }) => (
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button type="button" variant="secondary">
                                    Keep it
                                </Button>
                            </DialogClose>
                            <Button variant="destructive" disabled={processing}>
                                Clear conversation
                            </Button>
                        </DialogFooter>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

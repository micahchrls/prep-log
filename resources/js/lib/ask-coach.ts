import { store } from '@/routes/coach-messages';

type Piece =
    | { type: 'text'; text: string }
    | { type: 'done' }
    | { type: 'failed'; message: string };

const interrupted = 'The answer was interrupted. Try again.';

/**
 * Sends a question and passes on each piece of the answer. Returns null once the exchange is saved, or else the message
 * to show.
 */
export async function askCoach(
    question: string,
    onText: (text: string) => void,
    signal: AbortSignal,
): Promise<string | null> {
    try {
        const response = await fetch(store.url(), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': csrfToken(),
            },
            body: JSON.stringify({ question }),
            signal,
        });

        if (response.status === 422) {
            const refusal: { errors: { question: string[] } } =
                await response.json();

            return refusal.errors.question[0];
        }

        if (response.status === 401 || response.status === 419) {
            return 'You were signed out. Reload the page and sign in again.';
        }

        if (!response.ok || !response.body) {
            return interrupted;
        }

        for await (const line of readLines(response.body)) {
            const piece: Piece = JSON.parse(line);

            if (piece.type === 'text') {
                onText(piece.text);
            } else {
                return piece.type === 'done' ? null : piece.message;
            }
        }

        return interrupted;
    } catch {
        return interrupted;
    }
}

/** A piece of the stream can end in the middle of a line, or of a character. */
async function* readLines(body: ReadableStream<Uint8Array>) {
    const reader = body.getReader();
    const decoder = new TextDecoder();
    let rest = '';

    while (true) {
        const { done, value } = await reader.read();

        if (done) {
            return;
        }

        const lines = (rest + decoder.decode(value, { stream: true })).split(
            '\n',
        );
        rest = lines.pop() ?? '';
        yield* lines;
    }
}

function csrfToken(): string {
    const cookie = document.cookie
        .split('; ')
        .find((entry) => entry.startsWith('XSRF-TOKEN='));

    return decodeURIComponent(cookie?.slice('XSRF-TOKEN='.length) ?? '');
}

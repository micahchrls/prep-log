import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { SharedData } from '@/components/coach-consent';
import { Panel } from '@/components/panel';
import { PhotoReviewForm } from '@/components/photo-review-form';
import type { Photo, Pose } from '@/components/progress-photos';
import { RowActions } from '@/components/row-actions';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/dates';
import type { CoachAccess } from '@/pages/coach';
import {
    destroy as withdraw,
    store as agree,
} from '@/routes/photo-review-consent';
import { destroy } from '@/routes/photo-reviews';

type Review = {
    id: number;
    /** The earliest first. */
    dates: string[];
    poses: string[];
    bodyFat: { low: number; high: number };
    stronger: string[];
    lessDeveloped: string[];
    changes: string[];
    hardToCompare: string[];
};

export type ReviewState = {
    access: CoachAccess;
    hasConsented: boolean;
    /** The newest first. */
    reviews: Review[];
};

/** Asks Claude to describe chosen photos, and keeps what it said. */
export function PhotoReviews({
    state,
    photos,
    poses,
}: {
    state: ReviewState;
    photos: Photo[];
    poses: Pose[];
}) {
    return (
        <Panel>
            <div className="grid gap-1">
                <h3 className="font-semibold">AI photo review</h3>
                <p className="text-sm text-muted-foreground">
                    Claude, an AI model, describes the photos you choose. It can
                    be wrong, and nothing in Prep Log is worked out from what it
                    says.
                </p>
            </div>
            {state.access === 'not_set_up' && (
                <p className="text-sm">
                    Photo reviews aren&apos;t set up here. Your photos work
                    without them.
                </p>
            )}
            {state.access === 'needs_consent' && <Consent />}
            {state.access === 'ready' && photos.length > 0 && (
                <PhotoReviewForm photos={photos} poses={poses} />
            )}
            {state.reviews.map((review) => (
                <ReviewCard key={review.id} review={review} />
            ))}
            {state.hasConsented && <Withdraw />}
        </Panel>
    );
}

/** What is sent, to whom and for how long, before a person agrees. The coach's consent doesn't cover photos. */
function Consent() {
    return (
        <div className="grid gap-4 text-sm">
            <p>
                Photo reviews are off. If you turn them on, Prep Log sends the
                photos you choose to Anthropic, the company in the United States
                that makes Claude, each time you press the review button. This
                is separate from the coach.
            </p>
            <SharedData
                title="Sent"
                items={[
                    'The photos you choose, at most 6',
                    'Their poses and dates',
                ]}
            />
            <SharedData
                title="Never sent"
                items={[
                    'Your name, email or date of birth',
                    'Your weight, height, goal, logs or health answer',
                ]}
            />
            <p>
                Everything in a photo is sent, so leave out your face and
                anything else you don&apos;t want to share.
            </p>
            <div className="grid gap-1">
                <h4 className="font-medium">How long it is kept</h4>
                <p>
                    Anthropic deletes requests within 30 days, but can keep
                    content that its safety checks flag for up to 2 years. Prep
                    Log keeps a review until you delete it, one of its photos or
                    your account.
                </p>
            </div>
            <p>
                You can turn photo reviews off again here at any time. That
                stops new ones, but doesn&apos;t recall what was already sent.
            </p>
            <Form {...agree.form()} options={{ preserveScroll: true }}>
                {({ processing }) => (
                    <Button
                        disabled={processing}
                        className="h-auto min-h-11 w-full whitespace-normal"
                    >
                        Agree and turn on photo reviews
                    </Button>
                )}
            </Form>
        </div>
    );
}

function Withdraw() {
    return (
        <Form {...withdraw.form()} options={{ preserveScroll: true }}>
            {({ processing }) => (
                <div className="grid gap-2 border-t pt-4 text-sm">
                    <p className="text-muted-foreground">
                        You agreed to send photos to Anthropic when you ask for
                        a review.
                    </p>
                    <Button
                        variant="outline"
                        size="sm"
                        disabled={processing}
                        className="w-fit"
                    >
                        Turn photo reviews off
                    </Button>
                </div>
            )}
        </Form>
    );
}

function ReviewCard({ review }: { review: Review }) {
    const name = review.dates.map(formatDate).join(' and ');
    const latest = review.dates[review.dates.length - 1];

    return (
        <article className="grid gap-3 rounded-md border p-4 text-sm">
            <div className="flex items-start gap-2">
                <div className="min-w-0 flex-1">
                    <h4 className="font-medium">{name}</h4>
                    <p className="text-muted-foreground">
                        {review.poses.join(', ')}
                    </p>
                </div>
                <RowActions
                    name={`review of ${name}`}
                    deleteUrl={destroy.url(review.id)}
                />
            </div>
            <Part title="Body fat, a rough estimate">
                <p>
                    {review.bodyFat.low} to {review.bodyFat.high}%
                    {review.dates.length > 1 && ` on ${formatDate(latest)}`}.
                    Photos can be off by more than this.
                </p>
            </Part>
            <Part title="More developed">
                <p>{listOf(review.stronger)}</p>
            </Part>
            <Part title="Less developed">
                <p>{listOf(review.lessDeveloped)}</p>
            </Part>
            {review.changes.length > 0 && (
                <Part title="What changed">
                    <Sentences items={review.changes} />
                </Part>
            )}
            {review.hardToCompare.length > 0 && (
                <Part title="What makes these photos hard to compare">
                    <Sentences items={review.hardToCompare} />
                </Part>
            )}
        </article>
    );
}

function listOf(groups: string[]): string {
    return groups.length > 0 ? groups.join(', ') : 'Nothing stood out.';
}

function Part({ title, children }: { title: string; children: ReactNode }) {
    return (
        <div className="grid gap-1">
            <h5 className="font-medium">{title}</h5>
            {children}
        </div>
    );
}

function Sentences({ items }: { items: string[] }) {
    return (
        <ul className="list-disc space-y-1 pl-5">
            {items.map((item) => (
                <li key={item} className="wrap-anywhere">
                    {item}
                </li>
            ))}
        </ul>
    );
}

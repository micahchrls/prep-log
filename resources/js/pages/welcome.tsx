import { Head, Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';

/** Invented weigh-ins (kg) for the illustration, one a day for four weeks. */
const sampleWeighIns = [
    82.4, 81.7, 82.9, 82.1, 81.5, 82.6, 81.9, 81.2, 82.3, 81.8, 80.9, 81.9,
    81.1, 81.6, 80.7, 81.7, 81.0, 80.4, 81.3, 80.8, 80.1, 81.2, 80.3, 80.8,
    79.8, 80.6, 80.0, 79.6,
];

const points = sampleWeighIns.map((kg, day) => {
    const week = sampleWeighIns.slice(Math.max(0, day - 6), day + 1);

    return {
        x: 12 + day * 24,
        dotY: toY(kg),
        lineY: toY(week.reduce((sum, value) => sum + value, 0) / week.length),
    };
});

function toY(kg: number): number {
    return 16 + (83 - kg) * 56;
}

const purposes = [
    {
        title: 'Log in a few taps',
        text: 'Weigh-ins, food, lifts and measurements, on a screen built for your phone.',
    },
    {
        title: 'See the trend, not the noise',
        text: 'A 7-day average shows where your weight is going when single days jump around.',
    },
    {
        title: 'Check in every two weeks',
        text: 'Fixed rules for your goal say whether you are on track, and may suggest new targets. You decide.',
    },
];

export default function Welcome() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Know whether your plan is working" />
            <div className="mx-auto flex min-h-svh max-w-5xl flex-col px-5 py-5 md:px-8">
                <header className="flex items-center gap-2 font-semibold">
                    <AppLogoIcon
                        aria-hidden
                        className="size-7 fill-current text-primary"
                    />
                    Prep Log
                </header>

                <main className="flex flex-1 flex-col justify-center gap-10 py-10">
                    <div className="grid gap-5">
                        <h1 className="max-w-[18ch] text-4xl leading-[1.05] font-semibold tracking-tight text-balance md:text-6xl">
                            Know when to change what you eat
                        </h1>
                        <p className="max-w-[55ch] text-muted-foreground md:text-lg">
                            Prep Log tracks a cut, bulk, recomp, maintenance or
                            strength goal, and tells you when your logs support
                            a change.
                        </p>
                        <div className="flex flex-wrap gap-3">
                            {auth.user ? (
                                <Button asChild size="lg">
                                    <Link href={dashboard()}>Open Today</Link>
                                </Button>
                            ) : (
                                <>
                                    <Button asChild size="lg">
                                        <Link href={login()}>Sign in</Link>
                                    </Button>
                                    <Button asChild size="lg" variant="outline">
                                        <Link href={register()}>Register</Link>
                                    </Button>
                                </>
                            )}
                        </div>
                        {!auth.user && (
                            <p className="text-sm text-muted-foreground">
                                Registration is by invitation.
                            </p>
                        )}
                    </div>

                    <figure className="grid gap-3">
                        <svg
                            viewBox="0 0 672 220"
                            role="img"
                            aria-label="Example: daily weigh-ins jump up and down while their 7-day average falls steadily"
                            className="w-full overflow-visible"
                        >
                            {points.map((point) => (
                                <circle
                                    key={point.x}
                                    cx={point.x}
                                    cy={point.dotY}
                                    r="5"
                                    className="fill-muted-foreground/70"
                                />
                            ))}
                            <polyline
                                points={points
                                    .map((point) => `${point.x},${point.lineY}`)
                                    .join(' ')}
                                fill="none"
                                strokeWidth="5"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                                className="stroke-chart-1"
                            />
                        </svg>
                        <figcaption className="text-sm text-muted-foreground">
                            Four example weeks: each dot is a weigh-in, the line
                            is the 7-day average.
                        </figcaption>
                    </figure>

                    <dl className="grid gap-6 border-t pt-8 md:grid-cols-3 md:gap-10">
                        {purposes.map((purpose) => (
                            <div key={purpose.title} className="grid gap-1">
                                <dt className="font-medium">{purpose.title}</dt>
                                <dd className="text-sm text-muted-foreground">
                                    {purpose.text}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </main>
            </div>
        </>
    );
}

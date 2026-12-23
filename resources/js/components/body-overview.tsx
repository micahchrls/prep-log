import { Link } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { DataTable } from '@/components/chart-figure';
import { Panel } from '@/components/panel';
import { StopCutAlert } from '@/components/stop-cut-alert';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { formatFigure, formatWhole, goalNames } from '@/lib/goals';
import { dashboard, goal as goalPage } from '@/routes';

type Bmi = {
    value: number;
    category: 'underweight' | 'healthy' | 'overweight' | 'obesity';
    weightKg: number;
    /** Whether the weight is the 7-day average. Otherwise it is the latest weigh-in. */
    isAverage: boolean;
    /** What the Goal screen says about a cut at this weight. */
    warning: string | null;
    /** On a cut with a BMI below 18.5. */
    stopCut: boolean;
};

type IdealWeight = {
    lowest: number;
    highest: number;
    formulas: { name: string; kg: number }[];
};

type Potential = {
    /** Whether the height is one the rule fits best. */
    fitsBest: boolean;
    weights: { bodyFat: number; kg: number }[];
};

type Example = {
    goal: 'maintenance' | 'cut' | 'bulk';
    calories: number;
    splits: {
        name: 'moderate' | 'lower' | 'higher';
        protein: number;
        carbs: number;
        fat: number;
    }[];
};

export type Overview = {
    formula: 'male' | 'female';
    /** Null without a weigh-in. */
    bmi: Bmi | null;
    /** Null for a height the formulas don't fit. */
    idealWeight: IdealWeight | null;
    /** Null where the rule gives no good estimate. */
    potential: Potential | null;
    /** Empty without a weigh-in. */
    examples: Example[];
};

/** Figures worked out from the profile and weigh-ins, each with what it means and its limits. */
export function BodyOverview({ overview }: { overview: Overview }) {
    return (
        <>
            <BmiPanel bmi={overview.bmi} />
            <IdealWeightPanel ideal={overview.idealWeight} />
            <PotentialPanel
                potential={overview.potential}
                formula={overview.formula}
            />
            {overview.examples.length > 0 && (
                <ExamplesPanel examples={overview.examples} />
            )}
        </>
    );
}

const categoryNames: Record<Bmi['category'], string> = {
    underweight: 'underweight',
    healthy: 'healthy range',
    overweight: 'overweight',
    obesity: 'obesity',
};

function BmiPanel({ bmi }: { bmi: Bmi | null }) {
    return (
        <Panel>
            <Title title="BMI">
                Your weight compared with your height. It can&apos;t tell muscle
                from fat, so it often reads high for people who lift.
            </Title>
            {bmi === null ? (
                <p className="text-sm">
                    <Link href={dashboard()} className={link}>
                        Log your weight on Today
                    </Link>{' '}
                    to see this and the example macros.
                </p>
            ) : (
                <>
                    <Figure
                        value={bmi.value.toFixed(1)}
                        note={categoryNames[bmi.category]}
                    />
                    <p className="text-sm text-muted-foreground">
                        From {formatFigure(bmi.weightKg)} kg,{' '}
                        {bmi.isAverage
                            ? 'your 7-day average'
                            : 'your latest weigh-in'}
                        .
                    </p>
                    {bmi.stopCut ? (
                        <StopCutAlert />
                    ) : (
                        bmi.warning && (
                            <Alert variant="warning">
                                <TriangleAlert aria-hidden />
                                <AlertTitle role="heading" aria-level={4}>
                                    Before you start a cut
                                </AlertTitle>
                                <AlertDescription>
                                    <p>{bmi.warning}</p>
                                </AlertDescription>
                            </Alert>
                        )
                    )}
                </>
            )}
        </Panel>
    );
}

function IdealWeightPanel({ ideal }: { ideal: IdealWeight | null }) {
    return (
        <Panel>
            <Title title="Ideal weight, by four formulas">
                They use your height only, and come from an old diet rule,
                medicine dosing and insurance tables. They know nothing about
                your muscle or health, so they aren&apos;t goals.
            </Title>
            {ideal === null ? (
                <p className="text-sm">
                    There is no good estimate for your height. These formulas
                    weren&apos;t made for it.
                </p>
            ) : (
                <>
                    <Figure
                        value={`${ideal.lowest.toFixed(1)} to ${ideal.highest.toFixed(1)} kg`}
                    />
                    <Figures
                        rows={ideal.formulas.map(({ name, kg }) => ({
                            label: name,
                            value: `${kg.toFixed(1)} kg`,
                        }))}
                    />
                </>
            )}
        </Panel>
    );
}

function PotentialPanel({
    potential,
    formula,
}: {
    potential: Potential | null;
    formula: Overview['formula'];
}) {
    return (
        <Panel>
            <Title title="Maximum muscular potential">
                Roughly how much a man may weigh after many years of lifting
                without drugs. It is a rough rule of thumb by the coach Martin
                Berkhan, not a goal.
            </Title>
            {potential === null ? (
                <p className="text-sm">
                    {formula === 'female'
                        ? 'There is no good estimate for you. The rule was made from men who compete, and its author has none for women.'
                        : 'There is no good estimate for your height. The rule doesn’t go below 160 cm.'}
                </p>
            ) : (
                <>
                    <Figures
                        rows={potential.weights.map(({ bodyFat, kg }) => ({
                            label: `At ${bodyFat}% body fat`,
                            value: `${kg.toFixed(1)} kg`,
                        }))}
                    />
                    <p className="text-sm text-muted-foreground">
                        Height in cm minus 100 gives the weight in kg at about
                        5% body fat. The other two have the same lean mass and
                        more fat.
                        {!potential.fitsBest &&
                            ' The rule fits heights from 170 to 190 cm best, so this is even rougher for you.'}
                    </p>
                </>
            )}
        </Panel>
    );
}

const splitNames: Record<Example['splits'][number]['name'], string> = {
    moderate: 'Moderate carb',
    lower: 'Lower carb',
    higher: 'Higher carb',
};

function ExamplesPanel({ examples }: { examples: Example[] }) {
    const [chosen, setChosen] = useState(examples[0].goal);
    const example = examples.find(({ goal }) => goal === chosen) ?? examples[0];

    return (
        <Panel>
            <Title title="Example macros">
                These are examples of how the same calories can be split. Your
                real target is on{' '}
                <Link href={goalPage()} className={link}>
                    Goal
                </Link>
                .
            </Title>
            <div
                role="group"
                aria-label="Goal of the examples"
                className="grid auto-cols-fr grid-flow-col gap-2"
            >
                {examples.map(({ goal }) => (
                    <Button
                        key={goal}
                        variant={
                            goal === example.goal ? 'secondary' : 'outline'
                        }
                        aria-pressed={goal === example.goal}
                        className="px-2"
                        onClick={() => setChosen(goal)}
                    >
                        {goalNames[goal]}
                    </Button>
                ))}
            </div>
            <Figure
                value={`${formatWhole(example.calories)} kcal`}
                note={`a day, at the start of a new ${goalNames[example.goal].toLowerCase()} goal`}
            />
            <DataTable
                caption={`Example macros for ${goalNames[example.goal].toLowerCase()}`}
                rows={example.splits}
                rowKey={(split) => split.name}
                columns={[
                    {
                        label: 'Split',
                        value: (split) => splitNames[split.name],
                    },
                    {
                        label: 'Protein',
                        numeric: true,
                        value: (split) => `${split.protein} g`,
                    },
                    {
                        label: 'Fat',
                        numeric: true,
                        value: (split) => `${split.fat} g`,
                    },
                    {
                        label: 'Carbs',
                        numeric: true,
                        value: (split) => `${split.carbs} g`,
                    },
                ]}
            />
        </Panel>
    );
}

const link = 'font-medium text-primary underline underline-offset-4';

function Title({ title, children }: { title: string; children: ReactNode }) {
    return (
        <div className="grid gap-1">
            <h3 className="font-semibold">{title}</h3>
            <p className="text-sm text-muted-foreground">{children}</p>
        </div>
    );
}

function Figure({ value, note }: { value: string; note?: string }) {
    return (
        <p className="tabular-nums">
            <span className="text-2xl font-semibold">{value}</span>{' '}
            {note && (
                <span className="text-sm text-muted-foreground">{note}</span>
            )}
        </p>
    );
}

function Figures({ rows }: { rows: { label: string; value: string }[] }) {
    return (
        <dl className="divide-y text-sm tabular-nums">
            {rows.map((row) => (
                <div
                    key={row.label}
                    className="flex justify-between gap-4 py-2"
                >
                    <dt className="text-muted-foreground">{row.label}</dt>
                    <dd className="font-medium">{row.value}</dd>
                </div>
            ))}
        </dl>
    );
}

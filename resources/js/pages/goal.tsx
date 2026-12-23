import { Form, Head, Link } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { SetTargetForm } from '@/components/set-target-form';
import { TargetFigures } from '@/components/target-figures';
import type { TargetFiguresData } from '@/components/target-figures';
import { TargetWorkings } from '@/components/target-workings';
import type { Workings } from '@/components/target-workings';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/dates';
import { goalAims, goalNames } from '@/lib/goals';
import type { GoalType } from '@/lib/goals';
import { checkIn, dashboard, goal as goalPage } from '@/routes';
import { edit as editBody } from '@/routes/body-settings';
import { store } from '@/routes/goals';

type Option = TargetFiguresData & {
    type: GoalType;
    refusal: string | null;
    /** Something to consider first. The goal can still be started. */
    warning: string | null;
    workings: Workings;
};

type CurrentGoal = {
    id: number;
    type: GoalType;
    startedOn: string;
    target: (TargetFiguresData & { workings: Workings | null }) | null;
};

type PastGoal = {
    id: number;
    type: GoalType;
    startedOn: string;
    endedOn: string;
};

type Props =
    | { trackingOnly: true }
    | {
          trackingOnly: false;
          goal: CurrentGoal | null;
          calorieFloor: number;
          options: Option[];
          pastGoals: PastGoal[];
      };

export default function Goal(props: Props) {
    return (
        <>
            <Head title="Goal" />
            <div className="grid max-w-xl gap-8 p-4 md:p-6">
                {props.trackingOnly ? (
                    <div>
                        <Heading
                            title="Goal"
                            description="Your account is for tracking only, because general calorie formulas may not be safe for you. You can still log everything."
                            variant="small"
                        />
                        <Link
                            href={editBody()}
                            className="text-sm font-medium text-primary underline underline-offset-4"
                        >
                            Change your health answer
                        </Link>
                    </div>
                ) : (
                    <>
                        {props.goal && (
                            <Current
                                goal={props.goal}
                                calorieFloor={props.calorieFloor}
                            />
                        )}
                        <StartGoal
                            // Clears the choice once a goal has started.
                            key={props.goal?.id}
                            options={props.options}
                            current={props.goal}
                        />
                        {props.pastGoals.length > 0 && (
                            <PastGoals goals={props.pastGoals} />
                        )}
                    </>
                )}
            </div>
        </>
    );
}

function Current({
    goal,
    calorieFloor,
}: {
    goal: CurrentGoal;
    calorieFloor: number;
}) {
    return (
        <section className="grid gap-3">
            <Heading
                title={goalNames[goal.type]}
                description={`Since ${formatDate(goal.startedOn)}. Your daily target:`}
                variant="small"
            />
            {goal.target && (
                <>
                    <TargetFigures target={goal.target} />
                    {goal.target.workings && (
                        <TargetWorkings
                            goal={goal.type}
                            workings={goal.target.workings}
                        />
                    )}
                    <Link
                        href={checkIn()}
                        className="w-fit text-sm font-medium text-primary underline underline-offset-4"
                    >
                        Check in on this target
                    </Link>
                    <SetTargetForm
                        key={`${goal.target.protein}-${goal.target.carbs}-${goal.target.fat}`}
                        target={goal.target}
                        calorieFloor={calorieFloor}
                    />
                </>
            )}
        </section>
    );
}

function StartGoal({
    options,
    current,
}: {
    options: Option[];
    current: CurrentGoal | null;
}) {
    const [chosen, setChosen] = useState<GoalType | null>(null);
    const option = options.find(({ type }) => type === chosen);

    return (
        <section className="grid gap-4">
            <Heading
                title={current ? 'Start another goal' : 'Choose a goal'}
                description={
                    current
                        ? `Starting one ends your current goal (${goalNames[current.type].toLowerCase()}).`
                        : 'It sets your daily calories, protein, carbs and fat.'
                }
                variant="small"
            />
            {options.length === 0 ? (
                <p className="text-sm">
                    Targets are worked out from your weight.{' '}
                    <Link
                        href={dashboard()}
                        className="font-medium text-primary underline underline-offset-4"
                    >
                        Log your weight on Today
                    </Link>{' '}
                    first.
                </p>
            ) : (
                <Form {...store.form()} className="grid gap-4">
                    {({ processing, errors }) => (
                        <>
                            <fieldset className="grid gap-2">
                                <legend className="sr-only">Goal</legend>
                                {options.map(({ type }) => (
                                    <label
                                        key={type}
                                        className="flex items-start gap-3 rounded-md border bg-card p-3 text-sm has-checked:border-primary has-focus-visible:ring-[3px] has-focus-visible:ring-ring"
                                    >
                                        <input
                                            type="radio"
                                            name="type"
                                            value={type}
                                            required
                                            checked={type === chosen}
                                            onChange={() => setChosen(type)}
                                            className="mt-0.5 size-5 shrink-0 accent-primary outline-none"
                                        />
                                        <span>
                                            <span className="font-medium">
                                                {goalNames[type]}
                                            </span>
                                            <span className="block text-muted-foreground">
                                                {goalAims[type]}
                                            </span>
                                        </span>
                                    </label>
                                ))}
                            </fieldset>
                            <div aria-live="polite" className="grid gap-3">
                                {option?.refusal && (
                                    <p className="text-sm">{option.refusal}</p>
                                )}
                                {option && !option.refusal && (
                                    <>
                                        {option.warning && (
                                            // The live region around it already announces it.
                                            <Alert
                                                variant="warning"
                                                role="note"
                                            >
                                                <TriangleAlert aria-hidden />
                                                <AlertTitle
                                                    role="heading"
                                                    aria-level={3}
                                                >
                                                    Your weight is low for a cut
                                                </AlertTitle>
                                                <AlertDescription>
                                                    <p>{option.warning}</p>
                                                </AlertDescription>
                                            </Alert>
                                        )}
                                        <TargetFigures target={option} />
                                        <TargetWorkings
                                            goal={option.type}
                                            workings={option.workings}
                                        />
                                    </>
                                )}
                            </div>
                            <InputError message={errors.type} role="alert" />
                            <Button disabled={processing || !!option?.refusal}>
                                {option
                                    ? `Start ${goalNames[option.type].toLowerCase()}`
                                    : 'Start goal'}
                            </Button>
                        </>
                    )}
                </Form>
            )}
        </section>
    );
}

function PastGoals({ goals }: { goals: PastGoal[] }) {
    return (
        <section className="grid gap-3">
            <h2 className="font-medium">Past goals</h2>
            <ul className="divide-y rounded-md border bg-card text-sm">
                {goals.map((goal) => (
                    <li
                        key={goal.id}
                        className="flex flex-wrap justify-between gap-x-4 px-3 py-2"
                    >
                        <span>{goalNames[goal.type]}</span>
                        <span className="text-muted-foreground">
                            {formatDate(goal.startedOn)} to{' '}
                            {formatDate(goal.endedOn)}
                        </span>
                    </li>
                ))}
            </ul>
        </section>
    );
}

Goal.layout = {
    breadcrumbs: [
        { title: 'Today', href: dashboard() },
        { title: 'Goal', href: goalPage() },
    ],
};

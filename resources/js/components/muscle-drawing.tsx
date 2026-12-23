import { BACK_MUSCLES, FRONT_MUSCLES } from 'body-muscles';
import type { MuscleGroup } from '@/components/muscle-map';

/** How the library's names start for each of our groups. What fits none, such as a knee, stays plain. */
const partsOf: Record<string, string[]> = {
    chest: ['chest'],
    shoulders: ['shoulder', 'deltoid'],
    biceps: ['biceps'],
    triceps: ['triceps'],
    forearms: ['forearm'],
    // The library's upper lats lie over the shoulder blade, above where lats start.
    upper_back: ['traps', 'lats-upper'],
    lats: ['lats-mid', 'lats-lower'],
    lower_back: ['lower-back'],
    abs: ['abs', 'obliques'],
    glutes: ['gluteus'],
    quads: ['quads'],
    hamstrings: ['hamstrings'],
    calves: ['calves'],
};

/** The library draws both views in one space, with the back beside the front. */
const views = [
    { name: 'Front', viewBox: '0 0 35 93', parts: FRONT_MUSCLES },
    { name: 'Back', viewBox: '37 0 35 93', parts: BACK_MUSCLES },
];

/** The front and back of a body, with each muscle group in its colour. */
export default function MuscleDrawing({
    groups,
    colours,
    chosen,
    onChoose,
}: {
    groups: MuscleGroup[];
    /** By step of the scale. */
    colours: string[];
    chosen: string | null;
    onChoose: (group: string) => void;
}) {
    const groupOf = (part: string) =>
        groups.find(({ group }) =>
            partsOf[group]?.some((start) => part.startsWith(start)),
        );

    return (
        <div className="grid grid-cols-2 gap-2">
            {views.map((view) => (
                <figure key={view.name} className="grid gap-1">
                    <svg viewBox={view.viewBox} className="h-96 w-full">
                        {view.parts.map((part) => {
                            const group = groupOf(part.id);
                            const isChosen =
                                group !== undefined && group.group === chosen;

                            return (
                                <path
                                    key={part.id}
                                    d={part.path}
                                    fill={
                                        group
                                            ? colours[group.step]
                                            : 'var(--muscle-body)'
                                    }
                                    stroke={
                                        isChosen
                                            ? 'var(--foreground)'
                                            : 'var(--card)'
                                    }
                                    strokeWidth={isChosen ? 0.4 : 0.15}
                                    className={
                                        group ? 'cursor-pointer' : undefined
                                    }
                                    onClick={
                                        group && (() => onChoose(group.group))
                                    }
                                />
                            );
                        })}
                    </svg>
                    <figcaption className="text-center text-sm text-muted-foreground">
                        {view.name}
                    </figcaption>
                </figure>
            ))}
        </div>
    );
}
